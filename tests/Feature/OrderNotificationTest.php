<?php

namespace Tests\Feature;

use App\Actions\Designers\ReviewDesignerApplication;
use App\Actions\Designers\SubmitDesignerApplication;
use App\Enums\DesignerApplicationStatus;
use App\Enums\FulfilmentMethod;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentTransactionStatus;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Models\Category;
use App\Models\Order;
use App\Models\PaymentTransaction;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Notifications\CustomRequestUpdated;
use App\Notifications\DeliveryPricingNeeded;
use App\Notifications\DeliveryQuoteReady;
use App\Notifications\DesignerApplicationDecided;
use App\Notifications\DesignerApplicationReceived;
use App\Notifications\DesignerOrderPaid;
use App\Notifications\OrderPlaced;
use App\Notifications\PaymentConfirmed;
use App\Services\CartService;
use App\Services\DeliveryQuoteService;
use App\Services\OrderService;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class OrderNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_placing_a_pickup_order_notifies_only_the_customer(): void
    {
        $variant = $this->publishedVariant(stock: 6);
        Notification::fake();

        $order = $this->placeOrder($variant, 2, FulfilmentMethod::Pickup);

        Notification::assertSentTo($order->user, OrderPlaced::class, fn (OrderPlaced $notification): bool => $notification->orderNumber === $order->order_number
            && $notification->formattedTotal === '₦94,500.00'
            && ! $notification->awaitingDeliveryQuote);
        Notification::assertNothingSentTo($variant->product->designerProfile->user);
    }

    public function test_placing_a_delivery_order_asks_the_designer_for_a_price(): void
    {
        $variant = $this->publishedVariant(stock: 6);
        Notification::fake();

        $order = $this->placeOrder($variant, 1, FulfilmentMethod::CourierDelivery);

        Notification::assertSentTo($order->user, OrderPlaced::class, fn (OrderPlaced $notification): bool => $notification->awaitingDeliveryQuote);
        Notification::assertSentTo($variant->product->designerProfile->user, DeliveryPricingNeeded::class, fn (DeliveryPricingNeeded $notification): bool => $notification->designerOrderReference === $order->order_number.'-01');
    }

    public function test_delivery_price_and_acceptance_notify_the_other_party_once(): void
    {
        $variant = $this->publishedVariant(stock: 6);
        $order = $this->placeOrder($variant, 1, FulfilmentMethod::CourierDelivery);
        $quote = $order->designerOrders()->sole()->deliveryQuote;
        $quotes = app(DeliveryQuoteService::class);
        Notification::fake();

        $quotes->submit($quote, ['delivery_fee' => 3500, 'packaging_fee' => 500, 'estimated_min_days' => 1, 'estimated_max_days' => 3, 'expires_at' => now()->addDays(3)->toDateString()]);
        $quotes->accept($quote->refresh());
        $quotes->accept($quote->refresh());

        Notification::assertSentTo($order->user, DeliveryQuoteReady::class, fn (DeliveryQuoteReady $notification): bool => $notification->formattedTotal === '₦4,000.00');
        Notification::assertSentToTimes($variant->product->designerProfile->user, CustomRequestUpdated::class, 1);
    }

    public function test_confirmed_payment_notifies_customer_and_designer_once(): void
    {
        $variant = $this->publishedVariant(stock: 6);
        $order = $this->placeOrder($variant, 1, FulfilmentMethod::Pickup);
        $payment = $this->payment($order);
        Notification::fake();

        $this->recordSuccess($payment);
        $this->recordSuccess($payment);

        Notification::assertSentToTimes($order->user, PaymentConfirmed::class, 1);
        Notification::assertSentToTimes($variant->product->designerProfile->user, DesignerOrderPaid::class, 1);
    }

    public function test_failed_payment_notifies_nobody(): void
    {
        $order = $this->placeOrder($this->publishedVariant(stock: 6), 1, FulfilmentMethod::Pickup);
        $payment = $this->payment($order);
        Notification::fake();

        app(PaymentService::class)->handleSuccessfulWebhook(['reference' => $payment->reference, 'status' => 'failed', 'amount' => $payment->amount_minor, 'currency' => 'NGN']);

        Notification::assertNothingSent();
    }

    public function test_repeated_webhook_does_not_reopen_a_refunded_order(): void
    {
        $order = $this->placeOrder($this->publishedVariant(stock: 6), 1, FulfilmentMethod::Pickup);
        $payment = $this->payment($order);
        $this->recordSuccess($payment);
        $order->update(['payment_status' => PaymentStatus::Refunded, 'status' => OrderStatus::Cancelled]);
        $order->designerOrders()->update(['status' => OrderStatus::Cancelled]);
        Notification::fake();

        $this->recordSuccess($payment);

        $this->assertSame(PaymentStatus::Refunded, $order->refresh()->payment_status);
        $this->assertDatabaseCount('order_cancellation_requests', 0);
        Notification::assertNothingSent();
    }

    public function test_in_app_notice_is_immediate_while_email_is_queued(): void
    {
        $customer = User::factory()->create();
        config(['queue.default' => 'database']);
        Queue::fake();

        $customer->notify(new PaymentConfirmed('FH-1001', '₦45,000.00'));

        Queue::assertPushed(SendQueuedNotifications::class, fn (SendQueuedNotifications $job): bool => $job->channels === ['database'] && $job->connection === 'sync');
        Queue::assertPushed(SendQueuedNotifications::class, fn (SendQueuedNotifications $job): bool => $job->channels === ['mail'] && $job->connection !== 'sync');
    }

    public function test_application_decisions_notify_the_applicant(): void
    {
        $applicant = User::factory()->create();
        $administrator = User::factory()->administrator()->create();
        Notification::fake();
        $application = app(SubmitDesignerApplication::class)->handle($applicant, [
            'brand_name' => 'Ngozi Couture', 'business_phone' => '+2348012345678', 'city' => 'Ibadan', 'state' => 'Oyo',
            'years_experience' => 5, 'categories' => ['Ready-to-wear'], 'bio' => 'Contemporary Nigerian occasion wear with careful finishing.',
        ]);

        Notification::assertSentTo($applicant, DesignerApplicationReceived::class, fn (DesignerApplicationReceived $notification, array $channels): bool => in_array('mail', $channels, true)
            && $notification->toMail($applicant)->subject === 'We received your designer application'
            && str_contains($notification->toArray($applicant)['message'], 'Ngozi Couture'));

        app(ReviewDesignerApplication::class)->requestRevision($application, $administrator, 'Please add a portfolio link.');

        Notification::assertSentToTimes($administrator, CustomRequestUpdated::class, 1);
        Notification::assertSentTo($applicant, DesignerApplicationDecided::class, fn (DesignerApplicationDecided $notification): bool => $notification->status === DesignerApplicationStatus::RevisionRequested
            && str_contains($notification->toArray($applicant)['message'], 'Please add a portfolio link.'));
    }

    public function test_approval_and_rejection_email_the_applicant(): void
    {
        [$approvedApplicant, $rejectedApplicant] = User::factory()->count(2)->create();
        $administrator = User::factory()->administrator()->create();
        Notification::fake();
        $submit = app(SubmitDesignerApplication::class);
        $details = ['business_phone' => '+2348012345678', 'city' => 'Ibadan', 'state' => 'Oyo', 'years_experience' => 5, 'categories' => ['Ready-to-wear'], 'bio' => 'Contemporary Nigerian occasion wear with careful finishing.'];
        $approved = $submit->handle($approvedApplicant, ['brand_name' => 'Ngozi Couture', ...$details]);
        $rejected = $submit->handle($rejectedApplicant, ['brand_name' => 'Tunde Tailors', ...$details]);

        app(ReviewDesignerApplication::class)->approve($approved, $administrator);
        app(ReviewDesignerApplication::class)->reject($rejected, $administrator, 'The portfolio does not show your own work.');

        Notification::assertSentTo($approvedApplicant, DesignerApplicationDecided::class, fn (DesignerApplicationDecided $notification, array $channels): bool => in_array('mail', $channels, true)
            && $notification->toMail($approvedApplicant)->subject === 'Your designer application was approved');
        Notification::assertSentTo($rejectedApplicant, DesignerApplicationDecided::class, fn (DesignerApplicationDecided $notification, array $channels): bool => in_array('mail', $channels, true)
            && $notification->toMail($rejectedApplicant)->subject === 'Your designer application was not approved'
            && str_contains($notification->toArray($rejectedApplicant)['message'], 'The portfolio does not show your own work.'));
    }

    private function payment(Order $order): PaymentTransaction
    {
        return PaymentTransaction::factory()->for($order)->create([
            'status' => PaymentTransactionStatus::Initialized,
            'amount_minor' => $order->total_minor,
        ]);
    }

    private function recordSuccess(PaymentTransaction $payment): void
    {
        app(PaymentService::class)->handleSuccessfulWebhook(['reference' => $payment->reference, 'status' => 'success', 'amount' => $payment->amount_minor, 'currency' => 'NGN']);
    }

    private function placeOrder(ProductVariant $variant, int $quantity, FulfilmentMethod $method): Order
    {
        $customer = User::factory()->create();
        app(CartService::class)->add($customer, $variant, $quantity);

        return app(OrderService::class)->place($customer, [
            'contact_name' => 'Ada Customer',
            'contact_email' => 'ada@example.com',
            'contact_phone' => '+2348011112222',
            'fulfilment_methods' => [$variant->product->designer_profile_id => $method->value],
            'address_line_one' => '12 Allen Avenue',
            'city' => 'Ikeja',
            'state' => 'Lagos',
        ]);
    }

    private function publishedVariant(int $stock): ProductVariant
    {
        $designer = User::factory()->create();
        $administrator = User::factory()->administrator()->create();
        $application = app(SubmitDesignerApplication::class)->handle($designer, [
            'brand_name' => 'Ayo Stitches',
            'business_phone' => '+2348012345678',
            'city' => 'Ikeja',
            'state' => 'Lagos',
            'years_experience' => 5,
            'categories' => ['Ready-to-wear'],
            'bio' => 'A Nigerian fashion studio creating contemporary ready-to-wear and carefully finished occasion pieces.',
            'portfolio_url' => 'https://example.com/portfolio',
            'instagram_handle' => '@ayostitches',
        ]);
        $profile = $this->withPayoutDetails(app(ReviewDesignerApplication::class)->approve($application, $administrator));
        $profile->update([
            'is_published' => true,
            'published_at' => now(),
            'delivery_available' => true,
            'pickup_available' => true,
            'pickup_address' => '14 Fashion Street, Ikeja, Lagos',
        ]);
        $category = Category::create(['name' => 'Womenswear', 'slug' => 'womenswear', 'is_active' => true]);
        $product = Product::create([
            'designer_profile_id' => $profile->id,
            'category_id' => $category->id,
            'status' => ProductStatus::Published,
            'type' => ProductType::ReadyToWear,
            'name' => 'Adire Wrap Dress',
            'slug' => 'adire-wrap-dress',
            'description' => 'A contemporary wrap dress cut from hand-dyed adire cotton with a soft waist tie and considered finishing.',
            'price_minor' => 4500000,
            'currency' => 'NGN',
            'published_at' => now(),
        ]);
        $product->images()->create(['path' => 'products/test/dress.jpg', 'alt_text' => 'Adire dress', 'sort_order' => 0, 'is_primary' => true]);
        $variant = $product->variants()->create([
            'sku' => 'AYO-DRESS-M-INDIGO',
            'size' => 'M',
            'color_name' => 'Indigo',
            'color_hex' => '#243b6b',
            'stock_quantity' => $stock,
            'low_stock_threshold' => 2,
            'is_active' => true,
        ]);

        return $variant;
    }
}
