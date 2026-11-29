<?php

namespace Tests\Feature;

use App\Actions\Designers\ReviewDesignerApplication;
use App\Actions\Designers\SubmitDesignerApplication;
use App\Enums\CancellationEligibility;
use App\Enums\CancellationRequester;
use App\Enums\CancellationRequestStatus;
use App\Enums\CustomQuoteStatus;
use App\Enums\CustomRequestStatus;
use App\Enums\FulfilmentMethod;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\CustomQuote;
use App\Models\CustomRequest;
use App\Models\DesignerOrder;
use App\Models\DesignerProfile;
use App\Models\Order;
use App\Models\OrderCancellationRequest;
use App\Models\User;
use App\Notifications\CustomRequestUpdated;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class OrderCancellationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_expired_quotes_are_closed_and_both_participants_are_notified_once(): void
    {
        $this->travelTo('2026-11-29 10:00:00');
        $profile = $this->designerProfile();
        $customer = User::factory()->create();
        $customRequest = $this->customRequest($customer, $profile, CustomRequestStatus::QuoteSent);
        $quote = CustomQuote::query()->create([
            'custom_request_id' => $customRequest->id,
            'designer_profile_id' => $profile->id,
            'version' => 1,
            'status' => CustomQuoteStatus::Sent,
            'line_items' => [['description' => 'Design and tailoring', 'amount_minor' => 10000000]],
            'subtotal_minor' => 10000000,
            'production_days' => 14,
            'expires_at' => now()->subMinute(),
        ]);
        Notification::fake();

        $this->artisan('custom-orders:send-reminders')
            ->expectsOutputToContain('Expired 1 quotes.')
            ->assertSuccessful();
        $this->artisan('custom-orders:send-reminders')
            ->expectsOutputToContain('Expired 0 quotes.')
            ->assertSuccessful();

        $this->assertSame(CustomQuoteStatus::Expired, $quote->refresh()->status);
        $this->assertSame(CustomRequestStatus::Reviewing, $customRequest->refresh()->status);
        Notification::assertSentToTimes($customer, CustomRequestUpdated::class, 1);
        Notification::assertSentToTimes($profile->user, CustomRequestUpdated::class, 1);
    }

    public function test_customer_can_cancel_an_unpaid_order_immediately(): void
    {
        $profile = $this->designerProfile();
        [$customer, $order, $designerOrder] = $this->orderFor($profile, OrderStatus::AwaitingPayment, PaymentStatus::Pending);
        Notification::fake();

        $response = $this->actingAs($customer)->post(route('account.orders.cancellation-requests.store', [$order->order_number, $designerOrder->reference]), [
            'reason' => 'I no longer need this outfit for the planned event.',
        ]);

        $response->assertRedirect()->assertSessionHasNoErrors();
        $case = OrderCancellationRequest::query()->sole();
        $this->assertSame(CancellationRequestStatus::CancelledNoRefund, $case->status);
        $this->assertSame(CancellationEligibility::NoPayment, $case->eligibility);
        $this->assertSame(OrderStatus::Cancelled, $designerOrder->refresh()->status);
        $this->assertSame(OrderStatus::Cancelled, $order->refresh()->status);
        Notification::assertSentTo($profile->user, CustomRequestUpdated::class);
    }

    public function test_paid_order_not_in_production_requests_full_refund_review(): void
    {
        $profile = $this->designerProfile();
        [$customer, $order, $designerOrder] = $this->orderFor($profile, OrderStatus::Confirmed, PaymentStatus::Paid);
        Notification::fake();

        $this->actingAs($customer)->post(route('account.orders.cancellation-requests.store', [$order->order_number, $designerOrder->reference]), [
            'reason' => 'The event has been cancelled and production has not started.',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $case = OrderCancellationRequest::query()->sole();
        $this->assertSame(CancellationRequestStatus::PendingReview, $case->status);
        $this->assertSame(CancellationEligibility::FullRefund, $case->eligibility);
        $this->assertSame($designerOrder->total_minor, $case->refund_amount_minor);
        $this->assertSame(OrderStatus::Confirmed, $designerOrder->refresh()->status);
        $this->assertSame(PaymentStatus::Paid, $order->refresh()->payment_status);
    }

    public function test_paid_order_in_production_requires_manual_refund_review(): void
    {
        $profile = $this->designerProfile();
        [$customer, $order, $designerOrder] = $this->orderFor($profile, OrderStatus::Processing, PaymentStatus::Paid);

        $this->actingAs($customer)->post(route('account.orders.cancellation-requests.store', [$order->order_number, $designerOrder->reference]), [
            'reason' => 'My event date changed and I need operations to review the work completed.',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $case = OrderCancellationRequest::query()->sole();
        $this->assertSame(CancellationEligibility::ManualReview, $case->eligibility);
        $this->assertNull($case->refund_amount_minor);
        $this->assertSame(OrderStatus::Processing, $designerOrder->refresh()->status);
    }

    public function test_customer_cannot_cancel_an_order_after_dispatch(): void
    {
        $profile = $this->designerProfile();
        [$customer, $order, $designerOrder] = $this->orderFor($profile, OrderStatus::Shipped, PaymentStatus::Paid);

        $this->actingAs($customer)
            ->from(route('account.orders.show', $order->order_number))
            ->post(route('account.orders.cancellation-requests.store', [$order->order_number, $designerOrder->reference]), [
                'reason' => 'I want to cancel even though this order has already been dispatched.',
            ])
            ->assertRedirect(route('account.orders.show', $order->order_number))
            ->assertSessionHasErrors('cancellation');

        $this->assertDatabaseCount('order_cancellation_requests', 0);
        $this->assertSame(OrderStatus::Shipped, $designerOrder->refresh()->status);
    }

    public function test_another_customer_cannot_request_cancellation_for_private_order(): void
    {
        $profile = $this->designerProfile();
        [, $order, $designerOrder] = $this->orderFor($profile, OrderStatus::Confirmed, PaymentStatus::Paid);
        $stranger = User::factory()->create();

        $this->actingAs($stranger)->post(route('account.orders.cancellation-requests.store', [$order->order_number, $designerOrder->reference]), [
            'reason' => 'I should not be able to cancel another customer private order.',
        ])->assertNotFound();

        $this->assertDatabaseCount('order_cancellation_requests', 0);
    }

    public function test_designer_cancellation_creates_full_refund_obligation(): void
    {
        $profile = $this->designerProfile();
        [, $order, $designerOrder] = $this->orderFor($profile, OrderStatus::Confirmed, PaymentStatus::Paid);
        Notification::fake();

        $this->actingAs($profile->user)->patch(route('designer.orders.status.update', $designerOrder->reference), [
            'status' => OrderStatus::Cancelled->value,
            'cancellation_reason' => 'The agreed fabric is unavailable and no suitable replacement exists.',
        ])->assertRedirect(route('designer.orders.show', $designerOrder->reference));

        $case = OrderCancellationRequest::query()->sole();
        $this->assertSame(CancellationRequester::Designer, $case->requester);
        $this->assertSame(CancellationRequestStatus::RefundPending, $case->status);
        $this->assertSame($designerOrder->total_minor, $case->refund_amount_minor);
        $this->assertSame(OrderStatus::Cancelled, $designerOrder->refresh()->status);
        $this->assertSame(PaymentStatus::Paid, $order->refresh()->payment_status);
    }

    public function test_administrator_can_approve_manual_refund_amount_and_cancel_order(): void
    {
        $profile = $this->designerProfile();
        [$customer, $order, $designerOrder] = $this->orderFor($profile, OrderStatus::Processing, PaymentStatus::Paid);
        $administrator = User::factory()->administrator()->create();
        $case = $this->cancellationCase($customer, $order, $designerOrder, CancellationEligibility::ManualReview);
        Notification::fake();

        $this->actingAs($administrator)->patch(route('admin.cancellation-requests.update', $case), [
            'action' => 'approve',
            'refund_amount' => 25000,
            'resolution_note' => 'Fabric was already cut; approve the remaining refundable balance.',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(CancellationRequestStatus::RefundPending, $case->refresh()->status);
        $this->assertSame(2500000, $case->refund_amount_minor);
        $this->assertSame(OrderStatus::Cancelled, $designerOrder->refresh()->status);
        Notification::assertSentTo($customer, CustomRequestUpdated::class);
        Notification::assertSentTo($profile->user, CustomRequestUpdated::class);
    }

    public function test_administrator_can_record_completed_full_refund(): void
    {
        $profile = $this->designerProfile();
        [$customer, $order, $designerOrder] = $this->orderFor($profile, OrderStatus::Cancelled, PaymentStatus::Paid);
        $administrator = User::factory()->administrator()->create();
        $case = $this->cancellationCase($customer, $order, $designerOrder, CancellationEligibility::FullRefund, CancellationRequestStatus::RefundPending);
        $case->update(['refund_amount_minor' => $order->total_minor]);

        $this->actingAs($administrator)->patch(route('admin.cancellation-requests.update', $case), [
            'action' => 'mark_refunded',
            'refund_reference' => 'PAYSTACK-RFD-10001',
            'resolution_note' => 'Refund confirmed in the Paystack dashboard.',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(CancellationRequestStatus::Refunded, $case->refresh()->status);
        $this->assertSame('PAYSTACK-RFD-10001', $case->refund_reference);
        $this->assertSame(PaymentStatus::Refunded, $order->refresh()->payment_status);
    }

    public function test_administrator_can_view_cancellation_operations_queue(): void
    {
        $profile = $this->designerProfile();
        [$customer, $order, $designerOrder] = $this->orderFor($profile, OrderStatus::Confirmed, PaymentStatus::Paid);
        $administrator = User::factory()->administrator()->create();
        $this->cancellationCase($customer, $order, $designerOrder, CancellationEligibility::FullRefund);

        $this->actingAs($administrator)
            ->get(route('admin.cancellation-requests.index'))
            ->assertOk()
            ->assertSee($designerOrder->reference)
            ->assertSee('Full refund recommended');
    }

    private function designerProfile(): DesignerProfile
    {
        $designer = User::factory()->create();
        $administrator = User::factory()->administrator()->create();
        $application = app(SubmitDesignerApplication::class)->handle($designer, [
            'brand_name' => 'Cancellation Test Studio',
            'business_phone' => '+2348012345678',
            'city' => 'Ikeja',
            'state' => 'Lagos',
            'years_experience' => 5,
            'categories' => ['Custom orders'],
            'bio' => 'A Nigerian fashion studio creating custom occasion pieces with professional finishing.',
            'portfolio_url' => 'https://example.com/portfolio',
            'instagram_handle' => '@cancellationtest',
        ]);

        return app(ReviewDesignerApplication::class)->approve($application, $administrator);
    }

    /** @return array{User, Order, DesignerOrder} */
    private function orderFor(DesignerProfile $profile, OrderStatus $status, PaymentStatus $paymentStatus): array
    {
        $customer = User::factory()->create();
        $order = Order::factory()->for($customer)->create([
            'status' => $status,
            'payment_status' => $paymentStatus,
            'total_minor' => 5000000,
            'subtotal_minor' => 5000000,
        ]);
        $designerOrder = DesignerOrder::factory()
            ->for($order)
            ->for($profile, 'designerProfile')
            ->create([
                'status' => $status,
                'fulfilment_method' => FulfilmentMethod::Pickup,
                'subtotal_minor' => 5000000,
                'total_minor' => 5000000,
            ]);

        return [$customer, $order, $designerOrder];
    }

    private function cancellationCase(User $customer, Order $order, DesignerOrder $designerOrder, CancellationEligibility $eligibility, CancellationRequestStatus $status = CancellationRequestStatus::PendingReview): OrderCancellationRequest
    {
        return OrderCancellationRequest::query()->create([
            'order_id' => $order->id,
            'designer_order_id' => $designerOrder->id,
            'requested_by_user_id' => $customer->id,
            'requester' => CancellationRequester::Customer,
            'status' => $status,
            'eligibility' => $eligibility,
            'reason' => 'The customer submitted a detailed cancellation reason for operations review.',
        ]);
    }

    private function customRequest(User $customer, DesignerProfile $profile, CustomRequestStatus $status): CustomRequest
    {
        return CustomRequest::query()->create([
            'user_id' => $customer->id,
            'designer_profile_id' => $profile->id,
            'reference' => 'ASX-EXPIRING-QUOTE',
            'status' => $status,
            'outfit_type' => 'Custom embroidered outfit',
            'description' => 'A professionally fitted custom outfit for a special event.',
            'desired_date' => now()->addMonth(),
            'fabric_source' => 'designer',
            'quantity' => 1,
            'fulfilment_method' => 'pickup',
            'contact_name' => $customer->name,
            'contact_email' => $customer->email,
            'contact_phone' => '+2348011112222',
            'measurement_snapshot' => ['unit' => 'inches', 'measurements' => ['chest' => 38]],
            'submitted_at' => now(),
        ]);
    }
}
