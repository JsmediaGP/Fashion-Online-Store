<?php

namespace Tests\Feature;

use App\Actions\Designers\ReviewDesignerApplication;
use App\Actions\Designers\SubmitDesignerApplication;
use App\Enums\FulfilmentMethod;
use App\Enums\IssueParty;
use App\Enums\IssueReason;
use App\Enums\IssueRemedy;
use App\Enums\IssueStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentTransactionStatus;
use App\Enums\PayoutStatus;
use App\Enums\UserRole;
use App\Models\CustomRequest;
use App\Models\DesignerOrder;
use App\Models\DesignerProfile;
use App\Models\Order;
use App\Models\OrderIssue;
use App\Models\OrderItem;
use App\Models\PaymentTransaction;
use App\Models\User;
use App\Notifications\OrderIssueUpdated;
use App\Services\PaymentService;
use App\Services\ReportWindowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class OrderIssueWorkflowTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{IssueReason, bool, list<IssueRemedy>, IssueParty}> */
    public static function agreedRules(): array
    {
        [$refund, $alteration, $paid] = [IssueRemedy::Refund, IssueRemedy::Alteration, IssueRemedy::PaidAlteration];
        [$customer, $designer] = [IssueParty::Customer, IssueParty::Designer];

        return [
            'faulty ready-to-wear' => [IssueReason::Faulty, false, [$refund], $designer],
            'faulty custom' => [IssueReason::Faulty, true, [$alteration, $refund], $designer],
            'wrong item ready-to-wear' => [IssueReason::WrongItem, false, [$refund], $designer],
            'wrong item custom' => [IssueReason::WrongItem, true, [$refund], $designer],
            'not as described ready-to-wear' => [IssueReason::NotAsDescribed, false, [$refund], $designer],
            'not as described custom' => [IssueReason::NotAsDescribed, true, [$alteration, $refund], $designer],
            'courier damage ready-to-wear' => [IssueReason::CourierDamage, false, [$refund], $designer],
            'courier damage custom' => [IssueReason::CourierDamage, true, [$alteration, $refund], $designer],
            'poor fit is custom only' => [IssueReason::PoorFit, false, [], $designer],
            'poor fit custom' => [IssueReason::PoorFit, true, [$alteration], $designer],
            'wrong measurements is custom only' => [IssueReason::WrongMeasurements, false, [], $customer],
            'wrong measurements custom' => [IssueReason::WrongMeasurements, true, [$paid], $customer],
            'changed mind ready-to-wear' => [IssueReason::ChangedMind, false, [$refund], $customer],
            'changed mind is not allowed for custom' => [IssueReason::ChangedMind, true, [], $customer],
        ];
    }

    /** @param list<IssueRemedy> $remedies */
    #[DataProvider('agreedRules')]
    public function test_remedies_and_responsibility_follow_the_agreed_rules(IssueReason $reason, bool $custom, array $remedies, IssueParty $party): void
    {
        $this->assertSame($remedies, $reason->remedies($custom));
        $this->assertSame($party, $reason->responsibleParty());
    }

    public function test_reporting_a_fault_holds_the_payout_and_tells_the_designer(): void
    {
        Storage::fake('local');
        [$customer, $profile, $designerOrder] = $this->deliveredOrder();
        Notification::fake();

        $issue = $this->report($customer, $designerOrder);

        $this->assertSame(IssueStatus::AwaitingDesigner, $issue->status);
        $this->assertSame(4850000, $issue->refund_amount_minor);
        $this->assertSame(PayoutStatus::OnHold, $designerOrder->refresh()->payout_status);
        Storage::disk('local')->assertExists($issue->attachments()->sole()->path);
        Notification::assertSentTo($profile->user, OrderIssueUpdated::class);
        $this->assertDatabaseHas('audit_logs', ['event' => 'order_issue.opened', 'auditable_id' => $issue->id]);
    }

    public function test_open_case_keeps_the_payout_on_hold_after_the_report_period(): void
    {
        [$customer, , $designerOrder] = $this->deliveredOrder();
        $this->report($customer, $designerOrder);

        $this->travel(1)->days();
        $this->artisan('orders:process-issues')->assertSuccessful();
        $this->travel(30)->hours();
        $this->artisan('orders:process-issues')->assertSuccessful();

        $this->assertSame(PayoutStatus::OnHold, $designerOrder->refresh()->payout_status);
    }

    public function test_changed_mind_refund_excludes_delivery_and_is_not_offered_for_custom_work(): void
    {
        [$customer, , $designerOrder] = $this->deliveredOrder();
        $issue = $this->report($customer, $designerOrder, ['reason' => 'changed_mind', 'photos' => null]);
        $this->assertSame(4500000, $issue->refund_amount_minor);

        [$customCustomer, , $customOrder] = $this->deliveredOrder(custom: true);
        $this->actingAs($customCustomer)
            ->post(route('account.issues.store', $customOrder->reference), $this->reportData(['reason' => 'changed_mind']))
            ->assertSessionHasErrors('remedy');
        $this->assertSame(0, $customOrder->issues()->count());
    }

    public function test_photos_are_required_for_faults(): void
    {
        [$customer, , $designerOrder] = $this->deliveredOrder();

        $this->actingAs($customer)
            ->post(route('account.issues.store', $designerOrder->reference), $this->reportData(['photos' => null]))
            ->assertSessionHasErrors(['photos' => 'Add at least one photo showing the problem.']);
    }

    public function test_report_is_refused_while_another_case_is_open(): void
    {
        [$customer, , $designerOrder] = $this->deliveredOrder();
        $this->report($customer, $designerOrder);

        $this->actingAs($customer)->post(route('account.issues.store', $designerOrder->reference), $this->reportData())->assertSessionHasErrors('reason');

        $this->assertDatabaseCount('order_issues', 1);
    }

    public function test_after_the_period_only_a_hidden_fault_can_be_reported_until_its_deadline(): void
    {
        [$customer, , $designerOrder] = $this->deliveredOrder();
        $staff = User::factory()->create(['role' => UserRole::Staff]);
        Notification::fake();
        $this->travel(25)->hours();
        $this->artisan('orders:process-issues')->assertSuccessful();

        $this->actingAs($customer)
            ->post(route('account.issues.store', $designerOrder->reference), $this->reportData(['reason' => 'not_as_described']))
            ->assertSessionHasErrors('reason');

        $issue = $this->report($customer, $designerOrder);
        $this->assertTrue($issue->reported_after_window);
        $this->assertSame(IssueStatus::AwaitingDesigner, $issue->status);
        Notification::assertSentTo($staff, OrderIssueUpdated::class);

        [$lateCustomer, , $lateOrder] = $this->deliveredOrder();
        $this->travel(7)->days();
        $this->actingAs($lateCustomer)->post(route('account.issues.store', $lateOrder->reference), $this->reportData())->assertSessionHasErrors('reason');

        $this->assertDatabaseCount('order_issues', 1);
    }

    public function test_item_must_belong_to_the_reported_order(): void
    {
        [$customer, , $designerOrder] = $this->deliveredOrder();
        $otherItem = OrderItem::factory()->create();

        $this->actingAs($customer)
            ->post(route('account.issues.store', $designerOrder->reference), $this->reportData(['order_item_id' => $otherItem->id]))
            ->assertSessionHasErrors('order_item_id');
    }

    public function test_accepted_fault_is_returned_refunded_and_deducted_from_the_payout(): void
    {
        Storage::fake('local');
        [$customer, $profile, $designerOrder] = $this->deliveredOrder();
        $administrator = User::factory()->administrator()->create();
        $issue = $this->report($customer, $designerOrder);

        $this->actingAs($profile->user)->post(route('issues.respond', $issue), ['decision' => 'accept'])->assertSessionHasNoErrors();
        $this->assertSame(IssueStatus::AwaitingReturn, $issue->refresh()->status);

        $this->actingAs($customer)->post(route('issues.return', $issue), ['provider' => 'GIG', 'tracking' => 'GIG-1', 'cost' => 2500])->assertSessionHasErrors('receipt');
        $this->actingAs($customer)->post(route('issues.return', $issue), ['provider' => 'GIG', 'tracking' => 'GIG-1', 'cost' => 2500, 'receipt' => UploadedFile::fake()->image('receipt.jpg')])->assertSessionHasNoErrors();
        $this->actingAs($profile->user)->post(route('issues.receive', $issue), ['decision' => 'accept'])->assertSessionHasNoErrors();
        $this->assertSame(IssueStatus::RefundPending, $issue->refresh()->status);
        $this->assertSame(5100000, $issue->amountDueMinor());

        $this->actingAs($administrator)->post(route('issues.refund', $issue), ['refund_reference' => 'RF-1'])->assertSessionHasNoErrors();

        $designerOrder->refresh();
        $this->assertSame(IssueStatus::Resolved, $issue->refresh()->status);
        $this->assertSame(0, $designerOrder->payoutAmountMinor());
        $this->assertSame(PayoutStatus::NotPayable, $designerOrder->payout_status);
        $this->assertSame(PaymentStatus::Refunded, $designerOrder->order->refresh()->payment_status);
        $this->assertDatabaseHas('audit_logs', ['event' => 'order_issue.refunded', 'actor_id' => $administrator->id]);
    }

    public function test_changed_mind_customer_is_not_repaid_for_return_delivery(): void
    {
        [$customer, $profile, $designerOrder] = $this->deliveredOrder();
        $issue = $this->report($customer, $designerOrder, ['reason' => 'changed_mind', 'photos' => null]);
        $this->actingAs($profile->user)->post(route('issues.respond', $issue), ['decision' => 'accept']);

        $this->actingAs($customer)->post(route('issues.return', $issue), ['provider' => 'GIG', 'tracking' => 'GIG-1', 'cost' => 2500])->assertSessionHasNoErrors();

        $this->assertSame(0, $issue->refresh()->reimbursementMinor());
        $this->assertSame(4500000, $issue->amountDueMinor());
    }

    public function test_partial_refund_leaves_the_rest_payable_after_the_period(): void
    {
        [$customer, $profile, $designerOrder] = $this->deliveredOrder();
        $issue = $this->report($customer, $designerOrder, ['reason' => 'changed_mind', 'photos' => null]);
        $issue->update(['status' => IssueStatus::RefundPending]);
        $this->travel(3)->days();

        $this->actingAs(User::factory()->administrator()->create())->post(route('issues.refund', $issue), ['refund_reference' => 'RF-1']);

        $designerOrder->refresh();
        $this->assertSame(350000, $designerOrder->payoutAmountMinor());
        $this->assertSame(PayoutStatus::Eligible, $designerOrder->payout_status);
        $this->assertSame(PaymentStatus::Paid, $designerOrder->order->refresh()->payment_status);
    }

    public function test_disputed_report_is_decided_by_staff(): void
    {
        [$customer, $profile, $designerOrder] = $this->deliveredOrder();
        $staff = User::factory()->create(['role' => UserRole::Staff]);
        $issue = $this->report($customer, $designerOrder);
        $this->actingAs($profile->user)->post(route('issues.respond', $issue), ['decision' => 'dispute'])->assertSessionHasErrors('note');
        $this->actingAs($profile->user)->post(route('issues.respond', $issue), ['decision' => 'dispute', 'note' => 'The seam was intact when sent.']);
        $this->assertSame(IssueStatus::UnderReview, $issue->refresh()->status);

        $this->actingAs($staff)->post(route('issues.decide', $issue), ['outcome' => 'refund', 'responsible_party' => 'designer', 'refund_amount' => 100000, 'note' => 'The photos show a fault.'])->assertSessionHasErrors('refund_amount');
        $this->assertSame(IssueStatus::UnderReview, $issue->refresh()->status);

        $this->actingAs($staff)->post(route('issues.decide', $issue), ['outcome' => 'refund', 'responsible_party' => 'designer', 'refund_amount' => 20000, 'note' => 'The photos show a small fault.'])->assertSessionHasNoErrors();

        $this->assertSame(IssueStatus::RefundPending, $issue->refresh()->status);
        $this->assertSame(2000000, $issue->refund_amount_minor);
        $this->actingAs($staff)->post(route('issues.refund', $issue), ['refund_reference' => 'RF-1'])->assertForbidden();
    }

    public function test_rejected_report_releases_the_payout(): void
    {
        [$customer, , $designerOrder] = $this->deliveredOrder();
        $issue = $this->report($customer, $designerOrder);
        $issue->update(['status' => IssueStatus::UnderReview]);

        $this->actingAs(User::factory()->administrator()->create())->post(route('issues.decide', $issue), ['outcome' => 'reject', 'note' => 'The photos do not show a fault.']);

        $this->assertSame(IssueStatus::Rejected, $issue->refresh()->status);
        $this->assertSame(PayoutStatus::Holding, $designerOrder->refresh()->payout_status);
    }

    public function test_free_alteration_is_completed_when_the_customer_confirms_the_fix(): void
    {
        [$customer, $profile, $issue] = $this->alterationInProgress();

        $this->actingAs($profile->user)->post(route('issues.altered', $issue), ['note' => 'Waist taken in, sent with GIG.'])->assertSessionHasNoErrors();
        $this->actingAs($customer)->post(route('issues.confirm-alteration', $issue), ['decision' => 'fixed'])->assertSessionHasNoErrors();

        $this->assertSame(IssueStatus::Resolved, $issue->refresh()->status);
        $this->assertSame(4850000, $issue->designerOrder->payoutAmountMinor());
    }

    public function test_failed_alteration_can_become_a_refund_with_a_second_return(): void
    {
        [$customer, $profile, $issue] = $this->alterationInProgress();
        $this->actingAs($profile->user)->post(route('issues.altered', $issue), ['note' => 'Waist taken in, sent with GIG.']);
        $this->actingAs($customer)->post(route('issues.confirm-alteration', $issue), ['decision' => 'not_fixed', 'note' => 'It is still too tight.']);
        $this->assertSame(IssueStatus::UnderReview, $issue->refresh()->status);

        $this->actingAs(User::factory()->administrator()->create())->post(route('issues.decide', $issue), ['outcome' => 'refund', 'responsible_party' => 'designer', 'refund_amount' => 48500, 'requires_return' => 1, 'note' => 'The alteration did not work.']);

        $this->assertSame(IssueStatus::AwaitingReturn, $issue->refresh()->status);
    }

    public function test_wrong_measurements_become_a_paid_alteration_order(): void
    {
        [$customer, $profile, $designerOrder] = $this->deliveredOrder(custom: true);
        $issue = $this->report($customer, $designerOrder, ['reason' => 'wrong_measurements', 'remedy' => 'paid_alteration', 'photos' => null]);

        $this->actingAs($profile->user)->post(route('issues.respond', $issue), ['decision' => 'accept'])->assertSessionHasErrors('alteration_fee');
        $this->actingAs($profile->user)->post(route('issues.respond', $issue), ['decision' => 'accept', 'alteration_fee' => 8000])->assertSessionHasNoErrors();
        $this->actingAs($customer)->post(route('issues.accept-fee', $issue))->assertSessionHasNoErrors();

        $alteration = $issue->refresh()->alterationDesignerOrder;
        $this->assertSame(IssueStatus::Resolved, $issue->status);
        $this->assertSame(800000, $alteration->total_minor);
        $this->assertSame(OrderStatus::AwaitingDeliveryQuote, $alteration->status);
        $this->assertTrue($alteration->isCustomWork());
        $this->assertSame($customer->id, $alteration->order->user_id);
        $this->actingAs($customer)->get(route('account.orders.show', $alteration->order->order_number))->assertOk()->assertSee('Alteration:');
    }

    #[TestWith([IssueStatus::AwaitingDesigner, IssueStatus::UnderReview])]
    #[TestWith([IssueStatus::ReturnInTransit, IssueStatus::UnderReview])]
    #[TestWith([IssueStatus::InAlteration, IssueStatus::UnderReview])]
    #[TestWith([IssueStatus::AwaitingReturn, IssueStatus::Closed])]
    #[TestWith([IssueStatus::AwaitingFeeAcceptance, IssueStatus::Closed])]
    #[TestWith([IssueStatus::AlterationReturned, IssueStatus::Resolved])]
    public function test_missed_deadlines_move_the_case_on(IssueStatus $from, IssueStatus $to): void
    {
        [$customer, , $designerOrder] = $this->deliveredOrder();
        $issue = $this->report($customer, $designerOrder);
        $issue->update(['status' => $from, 'due_at' => now()->addHour()]);

        $this->artisan('orders:process-issues')->assertSuccessful();
        $this->assertSame($from, $issue->refresh()->status);

        $this->travel(2)->hours();
        $this->artisan('orders:process-issues')->assertSuccessful();
        $this->assertSame($to, $issue->refresh()->status);
    }

    public function test_customer_can_withdraw_before_sending_the_item_but_not_after(): void
    {
        [$customer, , $designerOrder] = $this->deliveredOrder();
        $issue = $this->report($customer, $designerOrder);
        $issue->update(['status' => IssueStatus::UnderReview, 'return_tracking' => 'GIG-1']);
        $this->actingAs($customer)->post(route('issues.withdraw', $issue))->assertSessionHasErrors('issue');

        $issue->update(['return_tracking' => null]);
        $this->actingAs($customer)->post(route('issues.withdraw', $issue))->assertSessionHasNoErrors();

        $this->assertSame(IssueStatus::Closed, $issue->refresh()->status);
        $this->assertSame(PayoutStatus::Holding, $designerOrder->refresh()->payout_status);
    }

    public function test_the_same_item_cannot_be_refunded_twice(): void
    {
        [$customer, , $designerOrder] = $this->deliveredOrder();
        OrderIssue::factory()->for($designerOrder)->create(['status' => IssueStatus::Resolved, 'refunded_at' => now(), 'refund_amount_minor' => 1000000]);

        $this->actingAs($customer)->post(route('account.issues.store', $designerOrder->reference), $this->reportData())->assertSessionHasErrors('order_item_id');
    }

    public function test_strangers_cannot_see_or_act_on_a_case(): void
    {
        Storage::fake('local');
        [$customer, , $designerOrder] = $this->deliveredOrder();
        [$stranger, $otherDesigner] = $this->deliveredOrder();
        $issue = $this->report($customer, $designerOrder);
        $attachment = $issue->attachments()->sole();

        foreach ([$stranger, $otherDesigner->user->refresh()] as $outsider) {
            $this->actingAs($outsider)->get(route('issues.show', $issue))->assertNotFound();
            $this->actingAs($outsider)->get(route('issue-attachments.show', $attachment))->assertNotFound();
            $this->actingAs($outsider)->post(route('issues.messages.store', $issue), ['body' => 'Hello'])->assertNotFound();
            $this->actingAs($outsider)->post(route('issues.respond', $issue), ['decision' => 'accept'])->assertNotFound();
            $this->actingAs($outsider)->post(route('issues.decide', $issue), ['outcome' => 'reject', 'note' => 'Not allowed to decide.'])->assertNotFound();
        }

        $this->actingAs($customer)->post(route('issues.respond', $issue), ['decision' => 'accept'])->assertNotFound();
        $this->assertSame(IssueStatus::AwaitingDesigner, $issue->refresh()->status);
    }

    public function test_internal_notes_are_hidden_from_customer_and_designer(): void
    {
        [$customer, $profile, $designerOrder] = $this->deliveredOrder();
        $issue = $this->report($customer, $designerOrder);
        $staff = User::factory()->create(['role' => UserRole::Staff]);

        $this->actingAs($staff)->post(route('issues.messages.store', $issue), ['body' => 'Customer has reported before.', 'internal' => 1])->assertSessionHasNoErrors();
        $this->actingAs($customer)->post(route('issues.messages.store', $issue), ['body' => 'Trying to hide this.', 'internal' => 1])->assertNotFound();

        $this->actingAs($staff)->get(route('issues.show', $issue))->assertOk()->assertSee('Customer has reported before.');
        $this->actingAs($customer)->get(route('issues.show', $issue))->assertOk()->assertDontSee('Customer has reported before.');
        $this->actingAs($profile->user)->get(route('issues.show', $issue))->assertOk()->assertDontSee('Customer has reported before.');
    }

    public function test_each_side_lists_only_its_own_cases(): void
    {
        [$customer, $profile, $designerOrder] = $this->deliveredOrder();
        [$otherCustomer, , $otherOrder] = $this->deliveredOrder();
        $issue = $this->report($customer, $designerOrder);
        $other = $this->report($otherCustomer, $otherOrder);

        $this->actingAs($customer)->get(route('issues.index'))->assertOk()->assertSee($issue->reference)->assertDontSee($other->reference);
        $this->actingAs($profile->user->refresh())->get(route('issues.index'))->assertOk()->assertSee($issue->reference)->assertDontSee($other->reference);
        $this->actingAs(User::factory()->administrator()->create())->get(route('issues.index'))->assertOk()->assertSee($issue->reference)->assertSee($other->reference);
    }

    public function test_repeated_webhook_does_not_undo_an_issue_refund(): void
    {
        [$customer, , $designerOrder] = $this->deliveredOrder();
        $issue = $this->report($customer, $designerOrder);
        $issue->update(['status' => IssueStatus::RefundPending]);
        $this->actingAs(User::factory()->administrator()->create())->post(route('issues.refund', $issue), ['refund_reference' => 'RF-1']);
        $payment = $designerOrder->order->paymentTransactions()->sole();

        app(PaymentService::class)->handleSuccessfulWebhook(['reference' => $payment->reference, 'status' => 'success', 'amount' => $payment->amount_minor, 'currency' => 'NGN']);

        $this->assertSame(PaymentStatus::Refunded, $designerOrder->order->refresh()->payment_status);
    }

    /** @param array<string, mixed> $overrides */
    private function report(User $customer, DesignerOrder $designerOrder, array $overrides = []): OrderIssue
    {
        $this->actingAs($customer)
            ->post(route('account.issues.store', $designerOrder->reference), $this->reportData($overrides))
            ->assertSessionHasNoErrors();

        return $designerOrder->issues()->latest('id')->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function reportData(array $overrides = []): array
    {
        return [
            'reason' => 'faulty',
            'remedy' => 'refund',
            'description' => 'The side seam opened the first time I tried it on.',
            'photos' => [UploadedFile::fake()->image('fault.jpg')],
            ...$overrides,
        ];
    }

    /** @return array{User, DesignerProfile, OrderIssue} */
    private function alterationInProgress(): array
    {
        Storage::fake('local');
        [$customer, $profile, $designerOrder] = $this->deliveredOrder(custom: true);
        $issue = $this->report($customer, $designerOrder, ['reason' => 'poor_fit', 'remedy' => 'alteration']);
        $this->actingAs($profile->user)->post(route('issues.respond', $issue), ['decision' => 'accept']);
        $this->actingAs($customer)->post(route('issues.return', $issue), ['provider' => 'GIG', 'tracking' => 'GIG-1']);
        $this->actingAs($profile->user)->post(route('issues.receive', $issue), ['decision' => 'accept']);
        $this->assertSame(IssueStatus::InAlteration, $issue->refresh()->status);

        return [$customer, $profile, $issue];
    }

    /**
     * @return array{User, DesignerProfile, DesignerOrder}
     */
    private function deliveredOrder(bool $custom = false, int $deliveryFee = 350000): array
    {
        $customer = User::factory()->create();
        $profile = $this->designerProfile('Ayo Stitches '.fake()->unique()->word());
        $order = Order::factory()->for($customer)->create([
            'status' => OrderStatus::Delivered,
            'payment_status' => PaymentStatus::Paid,
            'subtotal_minor' => 4500000,
            'delivery_fee_minor' => $deliveryFee,
            'total_minor' => 4500000 + $deliveryFee,
        ]);
        PaymentTransaction::factory()->for($order)->create(['status' => PaymentTransactionStatus::Successful, 'amount_minor' => $order->total_minor]);
        $designerOrder = DesignerOrder::factory()->for($order)->for($profile, 'designerProfile')->create([
            'status' => OrderStatus::Delivered,
            'fulfilment_method' => FulfilmentMethod::CourierDelivery,
            'subtotal_minor' => 4500000,
            'delivery_fee_minor' => $deliveryFee,
            'total_minor' => 4500000 + $deliveryFee,
            'delivered_at' => now(),
        ]);
        OrderItem::factory()->for($designerOrder)->create();

        if ($custom) {
            CustomRequest::factory()->create(['user_id' => $customer->id, 'designer_profile_id' => $profile->id, 'designer_order_id' => $designerOrder->id]);
        }

        app(ReportWindowService::class)->start($designerOrder);

        return [$customer, $profile, $designerOrder->refresh()];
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

        return $this->withPayoutDetails(app(ReviewDesignerApplication::class)->approve($application, $administrator));
    }
}
