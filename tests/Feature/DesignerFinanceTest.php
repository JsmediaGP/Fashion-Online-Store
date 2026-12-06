<?php

namespace Tests\Feature;

use App\Actions\Designers\ReviewDesignerApplication;
use App\Actions\Designers\SubmitDesignerApplication;
use App\Enums\CancellationEligibility;
use App\Enums\CancellationRequester;
use App\Enums\CancellationRequestStatus;
use App\Enums\CustomRequestStatus;
use App\Enums\FabricSource;
use App\Enums\FulfilmentMethod;
use App\Enums\IssueParty;
use App\Enums\IssueReason;
use App\Enums\IssueRemedy;
use App\Enums\IssueStatus;
use App\Enums\LedgerEntryType;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PayoutAccountStatus;
use App\Enums\PayoutKind;
use App\Enums\PayoutStatus;
use App\Enums\TransferStatus;
use App\Enums\UserRole;
use App\Models\CustomRequest;
use App\Models\DesignerLedgerEntry;
use App\Models\DesignerOrder;
use App\Models\DesignerPayout;
use App\Models\DesignerProfile;
use App\Models\Order;
use App\Models\OrderCancellationRequest;
use App\Models\OrderIssue;
use App\Models\User;
use App\Notifications\CustomRequestUpdated;
use App\Notifications\DesignerPayoutUpdated;
use App\Services\AccountNameMatcher;
use App\Services\DesignerFinanceService;
use App\Services\DesignerOrderWorkflow;
use App\Services\OrderCancellationService;
use App\Services\PlatformFee;
use App\Services\ReportWindowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use LogicException;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class DesignerFinanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_ready_to_wear_is_paid_once_after_the_report_period(): void
    {
        $profile = $this->verifiedDesigner();
        $designerOrder = $this->paidOrder($profile, OrderStatus::Delivered, 4500000);
        app(ReportWindowService::class)->start($designerOrder);
        $this->artisan('orders:process-issues');
        $this->assertDatabaseCount('designer_payouts', 0);

        $this->travel(49)->hours();
        $this->artisan('orders:process-issues');
        $this->artisan('orders:process-issues');

        $payout = DesignerPayout::query()->sole();
        $this->assertSame([PayoutKind::Final, TransferStatus::PendingApproval, 4500000], [$payout->kind, $payout->status, $payout->amount_minor]);
        $this->assertSame(0, $this->balance($profile));

        $this->finance()->approve($payout, $this->admin());

        $this->assertSame(TransferStatus::Paid, $payout->refresh()->status);
        $this->assertSame(4500000, $designerOrder->refresh()->sentMinor());
        $this->assertSame(0, $designerOrder->remainingMinor());
        $this->assertLedgerIsConsistent($profile);
    }

    #[TestWith([0, FabricSource::Designer, 2000000])]
    #[TestWith([3, FabricSource::Designer, 4000000])]
    #[TestWith([3, FabricSource::Customer, 2000000])]
    public function test_starting_custom_work_requests_the_agreed_upfront_amount(int $completedOrders, FabricSource $fabric, int $expected): void
    {
        $profile = $this->verifiedDesigner();
        $this->completeCustomOrders($profile, $completedOrders);
        $designerOrder = $this->customOrder($profile, 10000000, $fabric);

        $this->startWork($designerOrder);

        $payout = $designerOrder->payouts()->sole();
        $this->assertSame([PayoutKind::Advance, $expected], [$payout->kind, $payout->amount_minor]);
        $this->assertSame(10000000 - $expected, $designerOrder->refresh()->remainingMinor());
    }

    public function test_upfront_amount_is_capped(): void
    {
        $profile = $this->verifiedDesigner();
        $this->completeCustomOrders($profile, 3);
        $designerOrder = $this->customOrder($profile, 50000000);

        $this->startWork($designerOrder);

        $this->assertSame(10000000, $designerOrder->payouts()->sole()->amount_minor);
    }

    public function test_custom_work_cannot_start_until_measurements_are_confirmed(): void
    {
        $profile = $this->verifiedDesigner();
        $designerOrder = $this->customOrder($profile, 10000000);
        $url = route('designer.orders.status.update', $designerOrder->reference);

        $this->actingAs($profile->user)->patch($url, ['status' => 'processing'])->assertSessionHasErrors('measurements_confirmed');
        $this->assertSame(OrderStatus::Confirmed, $designerOrder->refresh()->status);

        $this->actingAs($profile->user)->patch($url, ['status' => 'processing', 'measurements_confirmed' => 1])->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::Processing, $designerOrder->refresh()->status);
        $this->assertSame(1, $designerOrder->payouts()->count());
    }

    public function test_unverified_designer_can_start_work_but_gets_no_upfront_payment(): void
    {
        $profile = $this->withPayoutDetails($this->designerProfile('Unverified Studio'));
        $designerOrder = $this->customOrder($profile, 10000000);

        $this->startWork($designerOrder);

        $this->assertDatabaseCount('designer_payouts', 0);
        $this->assertStringContainsString('payout details', $designerOrder->refresh()->advance_note);
    }

    public function test_second_upfront_payment_needs_a_fabric_photo_for_the_first(): void
    {
        $profile = $this->verifiedDesigner();
        $first = $this->customOrder($profile, 10000000);
        $this->startWork($first);
        $second = $this->customOrder($profile, 10000000);
        $this->startWork($second);
        $this->assertSame(0, $second->payouts()->count());
        $this->assertStringContainsString($first->reference, $second->refresh()->advance_note);

        $first->customRequest->productionUpdates()->create(['user_id' => $profile->user_id, 'stage' => 'fabric_confirmed', 'message' => 'Fabric bought.', 'image_path' => 'fabric.jpg', 'image_original_name' => 'fabric.jpg', 'image_mime' => 'image/jpeg']);
        $third = $this->customOrder($profile, 10000000);
        $this->startWork($third);
        $this->assertSame(1, $third->payouts()->count());
    }

    public function test_custom_order_pays_the_rest_after_delivery(): void
    {
        $profile = $this->verifiedDesigner();
        $designerOrder = $this->customOrder($profile, 10000000);
        $this->startWork($designerOrder);
        $this->finance()->approve($designerOrder->payouts()->sole(), $this->admin());
        $this->deliverAndClose($designerOrder);

        $final = $designerOrder->payouts()->where('kind', PayoutKind::Final)->sole();
        $this->assertSame(8000000, $final->amount_minor);
        $this->finance()->approve($final, $this->admin());

        $this->assertSame(10000000, $designerOrder->refresh()->load('payouts')->sentMinor());
        $this->assertSame(0, $designerOrder->remainingMinor());
        $this->assertLedgerIsConsistent($profile);
    }

    public function test_designer_who_cancels_owes_the_upfront_payment_and_platform_fee_and_it_is_recovered_later(): void
    {
        $profile = $this->verifiedDesigner();
        $designerOrder = $this->customOrder($profile, 10000000);
        $fee = $designerOrder->order->platform_fee_minor;
        $this->startWork($designerOrder);
        $this->finance()->approve($designerOrder->payouts()->sole(), $this->admin());

        app(OrderCancellationService::class)->cancelByDesigner($designerOrder, $profile->user, 'I can no longer complete this outfit.');
        $this->assertSame(-2000000 - $fee, $this->balance($profile));
        $this->assertStringContainsString('owe Asonex', $this->finance()->advanceFor($this->customOrder($profile, 5000000))['reason']);

        $next = $this->paidOrder($profile, OrderStatus::Delivered, 3000000);
        $this->deliverAndClose($next);

        $this->assertSame(1000000 - $fee, $next->payouts()->sole()->amount_minor);
        $this->assertSame(2000000 + $fee, $next->refresh()->recoveredMinor());
        $this->assertSame(0, $next->remainingMinor());
        $this->assertSame(0, $this->balance($profile));
        $this->assertLedgerIsConsistent($profile);
    }

    public function test_refund_after_the_designer_was_paid_is_recovered_from_later_earnings(): void
    {
        $profile = $this->verifiedDesigner();
        $designerOrder = $this->paidOrder($profile, OrderStatus::Delivered, 4500000);
        $this->deliverAndClose($designerOrder);
        $this->finance()->approve($designerOrder->payouts()->sole(), $this->admin());

        $this->refundHiddenFault($designerOrder, 1000000);

        $this->assertSame(-1050000, $this->balance($profile));
        $this->assertDatabaseHas('designer_ledger_entries', ['designer_order_id' => $designerOrder->id, 'type' => LedgerEntryType::RefundRecovered->value, 'amount_minor' => -1050000]);

        $next = $this->paidOrder($profile, OrderStatus::Delivered, 3000000);
        $this->deliverAndClose($next);

        $this->assertSame(1950000, $next->payouts()->sole()->amount_minor);
        $this->assertSame(0, $this->balance($profile));
        $this->assertLedgerIsConsistent($profile);
    }

    public function test_refund_before_the_payout_is_sent_reduces_that_payout(): void
    {
        $profile = $this->verifiedDesigner();
        $designerOrder = $this->paidOrder($profile, OrderStatus::Delivered, 4500000);
        $this->deliverAndClose($designerOrder);
        $original = $designerOrder->payouts()->sole();

        $this->refundHiddenFault($designerOrder, 1000000);

        $this->assertSame(TransferStatus::Rejected, $original->refresh()->status);
        $this->assertSame(3450000, $designerOrder->payouts()->where('status', TransferStatus::PendingApproval)->sole()->amount_minor);
        $this->assertSame(0, $this->balance($profile));
        $this->assertLedgerIsConsistent($profile);
    }

    public function test_unsent_upfront_payment_is_cancelled_when_the_order_is_cancelled(): void
    {
        $profile = $this->verifiedDesigner();
        $designerOrder = $this->customOrder($profile, 10000000);
        $this->startWork($designerOrder);

        app(OrderCancellationService::class)->cancelByDesigner($designerOrder, $profile->user, 'I can no longer complete this outfit.');

        $this->assertSame(TransferStatus::Rejected, $designerOrder->payouts()->sole()->status);
        $this->assertSame(-$designerOrder->order->platform_fee_minor, $this->balance($profile));
        $this->assertLedgerIsConsistent($profile);
    }

    public function test_designer_keeps_proven_costs_when_the_customer_cancels_after_work_starts(): void
    {
        $profile = $this->verifiedDesigner();
        $designerOrder = $this->customOrder($profile, 10000000);
        $this->startWork($designerOrder);
        $this->finance()->approve($designerOrder->payouts()->sole(), $this->admin());
        $case = OrderCancellationRequest::query()->create(['order_id' => $designerOrder->order_id, 'designer_order_id' => $designerOrder->id, 'requester' => CancellationRequester::Customer, 'status' => CancellationRequestStatus::PendingReview, 'eligibility' => CancellationEligibility::ManualReview, 'reason' => 'The event was postponed by the family.']);

        app(OrderCancellationService::class)->review($case, $this->admin(), 'approve', ['refund_amount_minor' => 7000000]);

        $this->assertSame(1000000, $designerOrder->payouts()->where('kind', PayoutKind::Final)->sole()->amount_minor);
        $this->assertSame(0, $case->refresh()->platform_fee_refund_minor);
        $this->assertLedgerIsConsistent($profile);
    }

    public function test_designer_cancellation_refunds_the_platform_fee(): void
    {
        $profile = $this->verifiedDesigner();
        $designerOrder = $this->paidOrder($profile, OrderStatus::Confirmed, 4500000);

        $case = app(OrderCancellationService::class)->cancelByDesigner($designerOrder, $profile->user, 'The fabric is no longer available.');

        $this->assertSame(4500000, $case->refund_amount_minor);
        $this->assertSame(225000, $case->platform_fee_refund_minor);
        $this->assertSame('₦47,250.00', $case->formattedRefundAmount());
    }

    public function test_failed_transfer_returns_the_money_to_the_balance_and_can_be_queued_again(): void
    {
        $profile = $this->verifiedDesigner('1234560000');
        $designerOrder = $this->paidOrder($profile, OrderStatus::Delivered, 4500000);
        $this->deliverAndClose($designerOrder);
        Notification::fake();

        $payout = $this->finance()->approve($designerOrder->payouts()->sole(), $this->admin());

        $this->assertSame(TransferStatus::Failed, $payout->status);
        $this->assertSame(4500000, $this->balance($profile));
        Notification::assertSentTo($profile->user, DesignerPayoutUpdated::class, fn (DesignerPayoutUpdated $notification): bool => str_contains($notification->heading, 'could not be completed'));

        $this->assertSame(1, $this->finance()->queueUnpaid($profile));
        $this->assertSame(0, $this->finance()->queueUnpaid($profile));
        $this->assertSame(0, $this->balance($profile));
        $this->assertLedgerIsConsistent($profile);
    }

    public function test_rejected_upfront_payment_is_paid_at_the_end_instead(): void
    {
        $profile = $this->verifiedDesigner();
        $designerOrder = $this->customOrder($profile, 10000000);
        $this->startWork($designerOrder);

        $this->finance()->reject($designerOrder->payouts()->sole(), $this->admin(), 'Please upload a clearer quote first.');
        $this->assertSame(0, $this->balance($profile));
        $this->deliverAndClose($designerOrder);

        $this->assertSame(10000000, $designerOrder->payouts()->where('kind', PayoutKind::Final)->sole()->amount_minor);
        $this->assertLedgerIsConsistent($profile);
    }

    public function test_money_waits_while_older_payout_details_are_unverified(): void
    {
        $profile = $this->withPayoutDetails($this->designerProfile('Waiting Studio'));
        $designerOrder = $this->paidOrder($profile, OrderStatus::Delivered, 4500000);
        $this->deliverAndClose($designerOrder);
        $this->assertDatabaseCount('designer_payouts', 0);
        $this->assertSame(4500000, $this->balance($profile));

        Livewire::actingAs($this->admin())->test('pages::admin.payouts.index')->call('verifyAccount', $profile->payoutAccount()->sole()->id)->assertHasNoErrors();

        $this->assertSame(4500000, $designerOrder->payouts()->sole()->amount_minor);
        $this->assertSame(0, $this->balance($profile));
    }

    public function test_payout_is_blocked_while_a_case_is_open_or_the_designer_is_suspended(): void
    {
        $profile = $this->verifiedDesigner();
        $designerOrder = $this->customOrder($profile, 10000000);
        $this->startWork($designerOrder);
        $payout = $designerOrder->payouts()->sole();
        OrderCancellationRequest::query()->create(['order_id' => $designerOrder->order_id, 'designer_order_id' => $designerOrder->id, 'requester' => CancellationRequester::Customer, 'status' => CancellationRequestStatus::PendingReview, 'eligibility' => CancellationEligibility::ManualReview, 'reason' => 'The event was postponed by the family.']);

        try {
            $this->finance()->approve($payout, $this->admin());
            $this->fail('A payout under review was approved.');
        } catch (ValidationException $exception) {
            $this->assertSame('This order has a cancellation under review.', $exception->errors()['payout'][0]);
        }

        OrderCancellationRequest::query()->update(['status' => CancellationRequestStatus::Rejected]);
        $profile->update(['status' => 'suspended']);

        $this->expectExceptionMessage('This designer is suspended.');
        $this->finance()->approve($payout, $this->admin());
    }

    public function test_the_same_payout_cannot_be_approved_twice(): void
    {
        $profile = $this->verifiedDesigner();
        $designerOrder = $this->customOrder($profile, 10000000);
        $this->startWork($designerOrder);
        $payout = $designerOrder->payouts()->sole();
        $this->finance()->approve($payout, $this->admin());

        $this->expectExceptionMessage('This payout has already been handled.');
        $this->finance()->approve($payout, $this->admin());
    }

    public function test_administrator_asking_for_new_bank_details_stops_payouts(): void
    {
        $profile = $this->verifiedDesigner();
        $designerOrder = $this->customOrder($profile, 10000000);
        $this->startWork($designerOrder);
        $this->submitAccount($profile, '9999991111');

        Livewire::actingAs($this->admin())->test('pages::admin.payouts.index')
            ->call('confirmRejection', 'account', $profile->payoutAccount()->sole()->id)
            ->set('reason', 'This account belongs to somebody else.')
            ->call('reject')
            ->assertHasNoErrors();

        $this->assertSame(PayoutAccountStatus::Rejected, $profile->payoutAccount()->sole()->status);
        $this->expectExceptionMessage('The designer’s payout details are not verified.');
        $this->finance()->approve($designerOrder->payouts()->sole(), $this->admin());
    }

    public function test_changing_bank_details_requires_the_password_and_hides_the_number(): void
    {
        $profile = $this->designerProfile('Secure Studio');
        $data = ['bank_code' => '058', 'account_number' => '0123456789'];
        $this->actingAs($profile->user)->put(route('designer.payout-account.update'), [...$data, 'password' => 'wrong'])->assertSessionHasErrors('password');
        $this->assertDatabaseCount('designer_payout_accounts', 0);

        $this->actingAs($profile->user)->put(route('designer.payout-account.update'), [...$data, 'password' => 'password'])->assertSessionHasNoErrors();

        $this->assertNotSame('0123456789', DB::table('designer_payout_accounts')->value('account_number'));
        $this->actingAs($profile->user)->get(route('designer.payout-account'))->assertOk()->assertSee('••••••6789')->assertDontSee('0123456789');
    }

    public function test_designer_sees_the_bank_account_name_before_saving(): void
    {
        $profile = $this->designerProfile('Ayo Stitches');

        $this->actingAs($profile->user)
            ->getJson(route('designer.payout-account.resolve', ['bank_code' => '058', 'account_number' => '0123456789']))
            ->assertOk()
            ->assertExactJson(['account_name' => strtoupper($profile->user->name), 'name_matches' => true]);
        $this->actingAs($profile->user)
            ->getJson(route('designer.payout-account.resolve', ['bank_code' => '058', 'account_number' => '0123451111']))
            ->assertOk()
            ->assertExactJson(['account_name' => 'SIMULATED OTHER PERSON', 'name_matches' => false]);
        $this->actingAs($profile->user)
            ->getJson(route('designer.payout-account.resolve', ['bank_code' => '058', 'account_number' => '0123450404']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['account_number' => 'We could not find this account. Check the bank and the account number.']);
        $this->actingAs($profile->user)
            ->getJson(route('designer.payout-account.resolve', ['bank_code' => '058', 'account_number' => '12345']))
            ->assertJsonValidationErrors('account_number');
        $this->actingAs(User::factory()->create())
            ->getJson(route('designer.payout-account.resolve', ['bank_code' => '058', 'account_number' => '0123456789']))
            ->assertForbidden();
    }

    public function test_bank_account_the_bank_cannot_find_is_not_saved(): void
    {
        $profile = $this->designerProfile('Ayo Stitches');

        $this->actingAs($profile->user)
            ->put(route('designer.payout-account.update'), ['bank_code' => '058', 'account_number' => '0123450404', 'password' => 'password'])
            ->assertSessionHasErrors(['account_number' => 'We could not find this account. Check the bank and the account number.']);

        $this->assertDatabaseCount('designer_payout_accounts', 0);
    }

    public function test_matching_bank_details_are_verified_automatically_and_release_waiting_money(): void
    {
        $profile = $this->designerProfile('Ayo Stitches');
        $designerOrder = $this->paidOrder($profile, OrderStatus::Delivered, 4500000);
        $this->deliverAndClose($designerOrder);

        $this->submitAccount($profile);

        $account = $profile->payoutAccount()->sole();
        $this->assertTrue($account->isVerified());
        $this->assertTrue($account->verified_automatically);
        $this->assertTrue($account->name_matches);
        $this->assertSame(4500000, $designerOrder->payouts()->sole()->amount_minor);
        $this->assertDatabaseHas('audit_logs', ['event' => 'payout_account.verified_automatically', 'actor_id' => $profile->user_id]);
    }

    public function test_mismatching_bank_name_holds_payouts_until_an_administrator_approves(): void
    {
        $profile = $this->designerProfile('Ayo Stitches');
        $designerOrder = $this->paidOrder($profile, OrderStatus::Delivered, 4500000);
        $this->deliverAndClose($designerOrder);
        Notification::fake();
        $administrator = $this->admin();

        $this->submitAccount($profile, '0123451111');

        $account = $profile->payoutAccount()->sole();
        $this->assertSame(PayoutAccountStatus::Pending, $account->status);
        $this->assertFalse($account->name_matches);
        $this->assertSame('SIMULATED OTHER PERSON', $account->account_name);
        $this->assertSame(0, $designerOrder->payouts()->count());
        Notification::assertSentTo($administrator, CustomRequestUpdated::class);
        $this->assertDatabaseHas('audit_logs', ['event' => 'payout_account.held_for_name_check']);
        Livewire::actingAs($administrator)->test('pages::admin.payouts.index')->assertSee('Bank details to look at')->assertSee('SIMULATED OTHER PERSON');

        Livewire::actingAs($administrator)->test('pages::admin.payouts.index')->call('verifyAccount', $account->id)->assertHasNoErrors();

        $this->assertTrue($account->refresh()->isVerified());
        $this->assertNull($account->review_note);
        $this->assertSame(4500000, $designerOrder->payouts()->sole()->amount_minor);
        Livewire::actingAs($administrator)->test('pages::admin.payouts.index')->assertDontSee('Bank details to look at');
    }

    public function test_matching_bank_name_does_not_alert_administrators(): void
    {
        $profile = $this->designerProfile('Ayo Stitches');
        Notification::fake();
        $administrator = $this->admin();

        $this->submitAccount($profile);

        Notification::assertNotSentTo($administrator, CustomRequestUpdated::class);
    }

    public function test_upfront_payment_only_needs_verified_bank_details(): void
    {
        $profile = $this->designerProfile('Ayo Stitches');
        $this->submitAccount($profile);
        $designerOrder = $this->customOrder($profile->refresh(), 10000000);

        $this->startWork($designerOrder);

        $this->assertSame(1, $designerOrder->payouts()->count());
    }

    #[TestWith(['ADA NGOZI OBI', 'Ada Obi', 'Ayo Stitches', true])]
    #[TestWith(['OBI ADA', 'Ada Obi', 'Ayo Stitches', true])]
    #[TestWith(['AYO STITCHES ENTERPRISES', 'Ada Obi', 'Ayo Stitches', true])]
    #[TestWith(['ADA BELLO', 'Ada Obi', 'Ayo Stitches', false])]
    #[TestWith(['TUNDE BELLO', 'Ada Obi', 'Ayo Stitches', false])]
    #[TestWith(['ADA BELLO', 'Ada', 'Ayo Stitches', false])]
    #[TestWith(['ÀRÀ STUDIO LTD', 'Ada Obi', 'Ara Studio', true])]
    public function test_bank_name_matching(string $accountName, string $person, string $brand, bool $expected): void
    {
        $this->assertSame($expected, app(AccountNameMatcher::class)->matches($accountName, $person, $brand));
    }

    public function test_only_administrators_can_open_payouts(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Staff]))->get(route('admin.payouts.index'))->assertForbidden();
        $this->actingAs(User::factory()->create())->get(route('designer.earnings'))->assertForbidden();
        $this->actingAs($this->admin())->get(route('admin.payouts.index'))->assertOk()->assertSee('Transfers are simulated');
    }

    public function test_designer_sees_only_their_own_earnings(): void
    {
        $profile = $this->verifiedDesigner();
        $designerOrder = $this->paidOrder($profile, OrderStatus::Delivered, 4500000);
        $this->deliverAndClose($designerOrder);
        $other = $this->verifiedDesigner('1111111111', 'Other Studio');

        $this->actingAs($profile->user)->get(route('designer.earnings'))->assertOk()->assertSee($designerOrder->reference)->assertSee('₦45,000.00');
        $this->actingAs($other->user)->get(route('designer.earnings'))->assertOk()->assertDontSee($designerOrder->reference);
    }

    public function test_ledger_entries_cannot_be_changed_or_deleted(): void
    {
        $profile = $this->verifiedDesigner();
        $this->deliverAndClose($this->paidOrder($profile, OrderStatus::Delivered, 4500000));
        $entry = DesignerLedgerEntry::query()->firstOrFail();

        try {
            $entry->update(['amount_minor' => 1]);
            $this->fail('A ledger entry was changed.');
        } catch (LogicException) {
            $this->assertNotSame(1, $entry->fresh()->amount_minor);
        }

        $this->expectException(LogicException::class);
        $entry->delete();
    }

    public function test_designer_with_payment_records_cannot_delete_their_account(): void
    {
        $profile = $this->verifiedDesigner();
        $this->deliverAndClose($this->paidOrder($profile, OrderStatus::Delivered, 4500000));

        Livewire::actingAs($profile->user)->test('pages::settings.delete-user-modal')->set('password', 'password')->call('deleteUser')->assertHasErrors('password');

        $this->assertModelExists($profile->user);
    }

    public function test_paystack_transfer_stays_processing_until_the_webhook_confirms_it(): void
    {
        $payout = $this->paystackPayout();
        Http::fake(['https://api.paystack.co/transfer' => Http::response(['status' => true, 'data' => ['status' => 'pending', 'transfer_code' => 'TRF_1']])]);
        $this->finance()->approve($payout, $this->admin());
        $this->assertSame(TransferStatus::Processing, $payout->refresh()->status);
        Http::assertSent(fn ($request): bool => $request['amount'] === 4500000 && $request['reference'] === $payout->reference && $request['recipient'] === 'RCP_TEST');

        $body = json_encode(['event' => 'transfer.success', 'data' => ['reference' => $payout->reference, 'amount' => 4500000, 'transfer_code' => 'TRF_1']], JSON_THROW_ON_ERROR);
        $post = fn (string $signature) => $this->call('POST', route('payments.paystack.webhook'), server: ['CONTENT_TYPE' => 'application/json', 'HTTP_X_PAYSTACK_SIGNATURE' => $signature], content: $body);
        $post(str_repeat('0', 128))->assertUnauthorized();
        $this->assertSame(TransferStatus::Processing, $payout->refresh()->status);
        $post(hash_hmac('sha512', $body, 'sk_test_secret'))->assertOk();
        $post(hash_hmac('sha512', $body, 'sk_test_secret'))->assertOk();

        $this->assertSame(TransferStatus::Paid, $payout->refresh()->status);
        $this->assertLedgerIsConsistent($payout->designerProfile);
    }

    public function test_unreachable_paystack_never_returns_money_that_may_have_been_sent(): void
    {
        $payout = $this->paystackPayout();
        Http::fake(['https://api.paystack.co/transfer' => fn () => throw new ConnectionException('timeout')]);

        $this->finance()->approve($payout, $this->admin());

        $this->assertSame(TransferStatus::Processing, $payout->refresh()->status);
        $this->assertSame(0, $this->balance($payout->designerProfile));
    }

    public function test_reversed_transfer_is_returned_once(): void
    {
        $payout = $this->paystackPayout();
        $payout->update(['status' => TransferStatus::Paid]);
        $data = ['reference' => $payout->reference, 'amount' => 4500000];

        $this->finance()->handleWebhook('transfer.reversed', $data);
        $this->finance()->handleWebhook('transfer.reversed', $data);

        $this->assertSame(TransferStatus::Reversed, $payout->refresh()->status);
        $this->assertSame(4500000, $this->balance($payout->designerProfile));
        $this->assertLedgerIsConsistent($payout->designerProfile);
    }

    private function finance(): DesignerFinanceService
    {
        return app(DesignerFinanceService::class);
    }

    private function admin(): User
    {
        return User::factory()->administrator()->create();
    }

    private function balance(DesignerProfile $profile): int
    {
        return $this->finance()->balance($profile);
    }

    private function assertLedgerIsConsistent(DesignerProfile $profile): void
    {
        $running = 0;

        foreach ($profile->ledgerEntries()->oldest('id')->get() as $entry) {
            $running += $entry->amount_minor;
            $this->assertSame($running, $entry->balance_after_minor);
        }
    }

    private function refundHiddenFault(DesignerOrder $designerOrder, int $amount): void
    {
        $issue = OrderIssue::factory()->for($designerOrder)->for($designerOrder->order)->create([
            'status' => IssueStatus::RefundPending,
            'reason' => IssueReason::Faulty,
            'remedy' => IssueRemedy::Refund,
            'responsible_party' => IssueParty::Designer,
            'reported_after_window' => true,
            'refund_amount_minor' => $amount,
            'platform_fee_refund_minor' => app(PlatformFee::class)->shareFor($designerOrder, $amount),
        ]);

        $this->actingAs($this->admin())->post(route('issues.refund', $issue), ['refund_reference' => 'RF-LATE'])->assertSessionHasNoErrors();
        $designerOrder->refresh();
    }

    private function verifiedDesigner(string $accountNumber = '0123456789', string $brand = 'Ayo Stitches'): DesignerProfile
    {
        $profile = $this->designerProfile($brand);
        $profile->payoutAccount()->create([
            'bank_code' => '058', 'bank_name' => 'Guaranty Trust Bank', 'account_number' => $accountNumber, 'account_last_four' => substr($accountNumber, -4),
            'account_name' => 'AYO STITCHES', 'status' => PayoutAccountStatus::Verified, 'recipient_code' => 'RCP_TEST',
        ]);

        return $profile->refresh();
    }

    private function submitAccount(DesignerProfile $profile, string $number = '0123456789'): void
    {
        $this->actingAs($profile->user)->put(route('designer.payout-account.update'), [
            'bank_code' => '058', 'account_number' => $number, 'password' => 'password',
        ])->assertSessionHasNoErrors();
    }

    private function paidOrder(DesignerProfile $profile, OrderStatus $status, int $amount): DesignerOrder
    {
        $fee = min(max((int) round($amount * 0.05), 50000), 500000);
        $order = Order::factory()->create(['status' => $status, 'payment_status' => PaymentStatus::Paid, 'subtotal_minor' => $amount, 'platform_fee_minor' => $fee, 'total_minor' => $amount + $fee]);

        return DesignerOrder::factory()->for($order)->for($profile, 'designerProfile')->create([
            'status' => $status, 'fulfilment_method' => FulfilmentMethod::Pickup, 'subtotal_minor' => $amount, 'total_minor' => $amount,
            'delivered_at' => $status === OrderStatus::Delivered ? now() : null,
        ]);
    }

    private function customOrder(DesignerProfile $profile, int $amount, FabricSource $fabric = FabricSource::Designer): DesignerOrder
    {
        $designerOrder = $this->paidOrder($profile, OrderStatus::Confirmed, $amount);
        CustomRequest::factory()->create(['designer_profile_id' => $profile->id, 'designer_order_id' => $designerOrder->id, 'status' => CustomRequestStatus::Confirmed, 'fabric_source' => $fabric]);

        return $designerOrder->refresh();
    }

    private function startWork(DesignerOrder $designerOrder): void
    {
        app(DesignerOrderWorkflow::class)->transition($designerOrder, OrderStatus::Processing, []);
        $designerOrder->refresh();
    }

    private function deliverAndClose(DesignerOrder $designerOrder): void
    {
        $designerOrder->update(['status' => OrderStatus::Delivered, 'delivered_at' => now()]);
        app(ReportWindowService::class)->start($designerOrder);
        $this->travel(73)->hours();
        $this->artisan('orders:process-issues')->assertSuccessful();
        $designerOrder->refresh();
    }

    private function completeCustomOrders(DesignerProfile $profile, int $count): void
    {
        for ($index = 0; $index < $count; $index++) {
            $this->customOrder($profile, 5000000)->update(['status' => OrderStatus::Delivered, 'payout_status' => PayoutStatus::Eligible, 'settled_at' => now()]);
        }
    }

    private function paystackPayout(): DesignerPayout
    {
        config()->set(['marketplace.transfer_driver' => 'paystack', 'services.paystack.secret_key' => 'sk_test_secret', 'services.paystack.webhook_secret' => null, 'services.paystack.base_url' => 'https://api.paystack.co']);
        Http::preventStrayRequests();
        $profile = $this->verifiedDesigner();
        $designerOrder = $this->paidOrder($profile, OrderStatus::Delivered, 4500000);
        $this->deliverAndClose($designerOrder);

        return $designerOrder->payouts()->sole();
    }

    private function designerProfile(string $brandName): DesignerProfile
    {
        $designer = User::factory()->create();
        $administrator = User::factory()->administrator()->create();
        $application = app(SubmitDesignerApplication::class)->handle($designer, [
            'brand_name' => $brandName,
            'business_phone' => '+2348012345678',
            'city' => 'Ikeja',
            'state' => 'Lagos',
            'years_experience' => 5,
            'categories' => ['Ready-to-wear'],
            'bio' => 'A Nigerian fashion studio creating contemporary ready-to-wear and carefully finished occasion pieces.',
            'portfolio_url' => 'https://example.com/portfolio',
            'instagram_handle' => '@designer',
        ]);

        return app(ReviewDesignerApplication::class)->approve($application, $administrator);
    }
}
