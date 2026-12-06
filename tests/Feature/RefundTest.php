<?php

namespace Tests\Feature;

use App\Enums\CancellationEligibility;
use App\Enums\CancellationRequester;
use App\Enums\CancellationRequestStatus;
use App\Enums\IssueParty;
use App\Enums\IssueStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentTransactionStatus;
use App\Enums\RefundStatus;
use App\Enums\UserRole;
use App\Models\DesignerOrder;
use App\Models\Order;
use App\Models\OrderCancellationRequest;
use App\Models\OrderIssue;
use App\Models\PaymentTransaction;
use App\Models\Refund;
use App\Models\User;
use App\Services\PaymentLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class RefundTest extends TestCase
{
    use RefreshDatabase;

    public function test_sending_a_cancellation_refund_closes_the_case_and_refunds_the_order(): void
    {
        $case = $this->cancellation();

        $this->actingAs($this->admin())->post(route('admin.cancellation-requests.refund', $case))->assertSessionHasNoErrors()->assertSessionHas('status', '₦47,250.00 was refunded.');

        $refund = Refund::query()->sole();
        $this->assertSame([RefundStatus::Completed, 4725000, 0], [$refund->status, $refund->amount_minor, $refund->bank_transfer_minor]);
        $this->assertSame(CancellationRequestStatus::Refunded, $case->refresh()->status);
        $this->assertSame($refund->provider_reference, $case->refund_reference);
        $this->assertSame(PaymentStatus::Refunded, $case->order->refresh()->payment_status);
        $this->assertDatabaseHas('audit_logs', ['event' => 'refund.completed']);
    }

    public function test_return_delivery_above_the_payment_is_left_for_a_bank_transfer(): void
    {
        $issue = $this->issue(['return_cost_minor' => 250000]);

        $this->actingAs($this->admin())->post(route('admin.issues.refund', $issue))->assertSessionHas('status', '₦47,250.00 was refunded. Send the remaining ₦2,500.00 by bank transfer.');

        $this->assertSame(IssueStatus::Resolved, $issue->refresh()->status);
        $this->assertSame(4975000, $issue->designerOrder->payout_deduction_minor);
    }

    public function test_a_case_is_never_refunded_twice(): void
    {
        $case = $this->cancellation();
        $admin = $this->admin();
        $this->actingAs($admin)->post(route('admin.cancellation-requests.refund', $case));

        $this->actingAs($admin)->post(route('admin.cancellation-requests.refund', $case))->assertSessionHasErrors('refund');

        $this->assertDatabaseCount('refunds', 1);
    }

    public function test_refunds_never_exceed_the_payment(): void
    {
        $case = $this->cancellation();
        Refund::query()->create(['reference' => 'asx-ref-earlier', 'refundable_type' => 'order', 'refundable_id' => 1, 'order_id' => $case->order_id, 'payment_transaction_id' => $case->order->paymentTransactions()->sole()->id, 'status' => RefundStatus::Completed, 'amount_minor' => 4000000]);

        $this->actingAs($this->admin())->post(route('admin.cancellation-requests.refund', $case));

        $refund = $case->refunds()->sole();
        $this->assertSame([725000, 4000000], [$refund->amount_minor, $refund->bank_transfer_minor]);
    }

    public function test_only_administrators_can_send_refunds(): void
    {
        $case = $this->cancellation();

        $this->actingAs(User::factory()->create(['role' => UserRole::Staff]))->post(route('admin.cancellation-requests.refund', $case))->assertForbidden();
        $this->actingAs(User::factory()->create())->post(route('admin.issues.refund', $this->issue()))->assertForbidden();

        $this->assertDatabaseCount('refunds', 0);
    }

    public function test_paystack_refund_waits_for_the_webhook_and_blocks_manual_recording(): void
    {
        $this->usePaystack();
        $case = $this->cancellation();
        $admin = $this->admin();
        Http::fake(['https://api.paystack.co/refund' => Http::response(['status' => true, 'data' => ['id' => 55, 'status' => 'pending']])]);
        $this->actingAs($admin)->post(route('admin.cancellation-requests.refund', $case));
        $this->assertSame(RefundStatus::Processing, Refund::query()->sole()->status);
        $this->actingAs($admin)->patch(route('admin.cancellation-requests.update', $case), ['action' => 'mark_refunded', 'refund_reference' => 'MANUAL'])->assertSessionHasErrors('action');

        $this->webhook('refund.processed', ['id' => 55, 'amount' => 4725000]);
        $this->webhook('refund.processed', ['id' => 55, 'amount' => 4725000]);

        $this->assertSame(RefundStatus::Completed, Refund::query()->sole()->status);
        $this->assertSame(CancellationRequestStatus::Refunded, $case->refresh()->status);
    }

    public function test_failed_paystack_refund_can_be_sent_again(): void
    {
        $this->usePaystack();
        $case = $this->cancellation();
        $admin = $this->admin();
        Http::fake(['https://api.paystack.co/refund' => Http::sequence()->push(['status' => false, 'message' => 'Insufficient balance'], 400)->push(['status' => true, 'data' => ['id' => 56, 'status' => 'processed']])]);

        $this->actingAs($admin)->post(route('admin.cancellation-requests.refund', $case))->assertSessionHasErrors(['refund' => 'The refund failed. Insufficient balance']);
        $this->assertSame(CancellationRequestStatus::RefundPending, $case->refresh()->status);
        $this->actingAs($admin)->post(route('admin.cancellation-requests.refund', $case))->assertSessionHasNoErrors();

        $this->assertSame(CancellationRequestStatus::Refunded, $case->refresh()->status);
    }

    public function test_unreachable_paystack_leaves_the_refund_processing(): void
    {
        $this->usePaystack();
        $case = $this->cancellation();
        Http::fake(['https://api.paystack.co/refund' => fn () => throw new ConnectionException('timeout')]);

        $this->actingAs($this->admin())->post(route('admin.cancellation-requests.refund', $case));

        $this->assertSame(RefundStatus::Processing, Refund::query()->sole()->status);
        $this->assertSame(CancellationRequestStatus::RefundPending, $case->refresh()->status);
    }

    public function test_refund_response_and_remaining_payment_are_written_to_the_payments_log(): void
    {
        $path = $this->logFile();

        $this->actingAs($this->admin())->post(route('admin.cancellation-requests.refund', $this->cancellation()));

        $log = File::get($path);
        $this->assertStringContainsString('SIMULATED refund.request', $log);
        $this->assertStringContainsString('SIMULATED refund.response', $log);
        $this->assertStringContainsString('"left_on_payment":"₦0.00"', $log);
    }

    public function test_payments_log_hides_private_details(): void
    {
        $path = $this->logFile();

        app(PaymentLog::class)->write('test', ['body' => ['account_number' => '0123456789', 'customer' => ['email' => 'ada@gmail.com'], 'amount' => 100]]);

        $log = File::get($path);
        $this->assertStringNotContainsString('0123456789', $log);
        $this->assertStringNotContainsString('ada@gmail.com', $log);
        $this->assertStringContainsString('6789', $log);
    }

    private function logFile(): string
    {
        $path = sys_get_temp_dir().'/asonex-payments-'.uniqid().'.log';
        config()->set('logging.channels.payments', ['driver' => 'single', 'path' => $path]);
        Log::forgetChannel('payments');
        $this->beforeApplicationDestroyed(fn () => File::delete($path));

        return $path;
    }

    private function usePaystack(): void
    {
        config()->set(['marketplace.transfer_driver' => 'paystack', 'services.paystack.secret_key' => 'sk_test_secret', 'services.paystack.webhook_secret' => null, 'services.paystack.base_url' => 'https://api.paystack.co']);
        Http::preventStrayRequests();
    }

    /** @param array<string, mixed> $data */
    private function webhook(string $event, array $data): void
    {
        $body = json_encode(['event' => $event, 'data' => $data], JSON_THROW_ON_ERROR);
        $this->call('POST', route('payments.paystack.webhook'), server: ['CONTENT_TYPE' => 'application/json', 'HTTP_X_PAYSTACK_SIGNATURE' => hash_hmac('sha512', $body, 'sk_test_secret')], content: $body)->assertOk();
    }

    private function admin(): User
    {
        return User::factory()->administrator()->create();
    }

    private function designerOrder(): DesignerOrder
    {
        $order = Order::factory()->create(['payment_status' => PaymentStatus::Paid, 'subtotal_minor' => 4500000, 'platform_fee_minor' => 225000, 'total_minor' => 4725000]);
        PaymentTransaction::factory()->for($order)->create(['status' => PaymentTransactionStatus::Successful, 'amount_minor' => 4725000]);

        return DesignerOrder::factory()->for($order)->create(['subtotal_minor' => 4500000, 'total_minor' => 4500000]);
    }

    private function cancellation(): OrderCancellationRequest
    {
        $designerOrder = $this->designerOrder();

        return OrderCancellationRequest::query()->create([
            'order_id' => $designerOrder->order_id, 'designer_order_id' => $designerOrder->id, 'requester' => CancellationRequester::Designer,
            'status' => CancellationRequestStatus::RefundPending, 'eligibility' => CancellationEligibility::FullRefund,
            'reason' => 'The fabric is no longer available.', 'refund_amount_minor' => 4500000, 'platform_fee_refund_minor' => 225000,
        ]);
    }

    /** @param array<string, mixed> $attributes */
    private function issue(array $attributes = []): OrderIssue
    {
        return OrderIssue::factory()->for($this->designerOrder())->create([
            'status' => IssueStatus::RefundPending, 'responsible_party' => IssueParty::Designer,
            'refund_amount_minor' => 4500000, 'platform_fee_refund_minor' => 225000, ...$attributes,
        ]);
    }
}
