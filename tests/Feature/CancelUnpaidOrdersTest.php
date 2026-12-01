<?php

namespace Tests\Feature;

use App\Actions\Designers\ReviewDesignerApplication;
use App\Actions\Designers\SubmitDesignerApplication;
use App\Enums\CancellationRequester;
use App\Enums\CancellationRequestStatus;
use App\Enums\FulfilmentMethod;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentTransactionStatus;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderCancellationRequest;
use App\Models\PaymentTransaction;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Notifications\CustomRequestUpdated;
use App\Notifications\OrderPaymentReminder;
use App\Notifications\UnpaidOrderCancelled;
use App\Services\CartService;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CancelUnpaidOrdersTest extends TestCase
{
    use RefreshDatabase;

    public function test_cancelling_an_order_returns_its_stock_once(): void
    {
        $variant = $this->publishedVariant(stock: 6);
        $order = $this->placeOrder($variant, 2, FulfilmentMethod::Pickup);
        $designerOrder = $order->designerOrders()->sole();
        $url = route('account.orders.cancellation-requests.store', [$order->order_number, $designerOrder->reference]);
        $data = ['reason' => 'I no longer need this outfit for the planned event.'];
        $this->assertSame(4, $variant->refresh()->stock_quantity);

        $this->actingAs($order->user)->post($url, $data)->assertSessionHasNoErrors();
        $this->actingAs($order->user)->post($url, $data)->assertSessionHasErrors('cancellation');

        $this->assertSame(6, $variant->refresh()->stock_quantity);
    }

    public function test_designer_cancelling_a_paid_order_returns_its_stock(): void
    {
        $variant = $this->publishedVariant(stock: 6);
        $order = $this->placeOrder($variant, 2, FulfilmentMethod::Pickup);
        $designerOrder = $order->designerOrders()->sole();
        $order->update(['payment_status' => PaymentStatus::Paid, 'status' => OrderStatus::Confirmed]);
        $designerOrder->update(['status' => OrderStatus::Confirmed]);

        $this->actingAs($designerOrder->designerProfile->user)
            ->patch(route('designer.orders.status.update', $designerOrder->reference), [
                'status' => OrderStatus::Cancelled->value,
                'cancellation_reason' => 'The fabric was damaged.',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(OrderStatus::Cancelled, $designerOrder->refresh()->status);
        $this->assertSame(6, $variant->refresh()->stock_quantity);
    }

    public function test_customer_is_reminded_once_before_an_unpaid_order_expires(): void
    {
        $variant = $this->publishedVariant(stock: 6);
        $order = $this->placeOrder($variant, 2, FulfilmentMethod::Pickup);
        Notification::fake();

        $this->travel(17)->hours();
        $this->artisan('orders:cancel-unpaid')->assertSuccessful();
        Notification::assertNothingSent();

        $this->travel(1)->hours();
        $this->artisan('orders:cancel-unpaid')->assertSuccessful();
        $this->travel(1)->hours();
        $this->artisan('orders:cancel-unpaid')->assertSuccessful();

        Notification::assertSentToTimes($order->user, OrderPaymentReminder::class, 1);
        Notification::assertSentTo($order->user, OrderPaymentReminder::class, fn (OrderPaymentReminder $reminder, array $channels): bool => $channels === ['database', 'mail']
            && $reminder->orderNumber === $order->order_number
            && $reminder->formattedTotal === '₦94,500.00'
            && $reminder->hoursRemaining === 6);
        $this->assertSame(OrderStatus::AwaitingPayment, $order->refresh()->status);
    }

    public function test_paid_customer_is_not_reminded(): void
    {
        $variant = $this->publishedVariant(stock: 6);
        $order = $this->placeOrder($variant, 2, FulfilmentMethod::Pickup);
        $order->update(['payment_status' => PaymentStatus::Paid, 'status' => OrderStatus::Confirmed]);
        Notification::fake();
        $this->travel(19)->hours();

        $this->artisan('orders:cancel-unpaid')->assertSuccessful();

        Notification::assertNothingSent();
    }

    public function test_overdue_order_is_never_cancelled_without_a_reminder_first(): void
    {
        $variant = $this->publishedVariant(stock: 6);
        $order = $this->placeOrder($variant, 2, FulfilmentMethod::Pickup);
        $this->travel(3)->days();

        $this->artisan('orders:cancel-unpaid')->assertSuccessful();
        $this->assertSame(OrderStatus::AwaitingPayment, $order->refresh()->status);

        $this->travel(6)->hours();
        $this->artisan('orders:cancel-unpaid')->assertSuccessful();
        $this->assertSame(OrderStatus::Cancelled, $order->refresh()->status);
    }

    public function test_expired_unpaid_order_is_cancelled_and_its_stock_is_returned(): void
    {
        $variant = $this->publishedVariant(stock: 6);
        $order = $this->placeOrder($variant, 2, FulfilmentMethod::Pickup);
        Notification::fake();
        $this->remindThenExpire();

        $this->artisan('orders:cancel-unpaid')->assertSuccessful();
        $this->artisan('orders:cancel-unpaid')->assertSuccessful();

        $case = OrderCancellationRequest::query()->sole();
        $this->assertSame(CancellationRequester::System, $case->requester);
        $this->assertSame(CancellationRequestStatus::CancelledNoRefund, $case->status);
        $this->assertSame(OrderStatus::Cancelled, $order->refresh()->status);
        $this->assertSame(6, $variant->refresh()->stock_quantity);
        Notification::assertSentToTimes($order->user, UnpaidOrderCancelled::class, 1);
        Notification::assertSentTo($order->user, UnpaidOrderCancelled::class, fn (UnpaidOrderCancelled $notification, array $channels): bool => $channels === ['database', 'mail']
            && $notification->reason === 'Payment was not completed in time, so the reserved items were released.');
        Notification::assertSentToTimes($order->designerOrders()->sole()->designerProfile->user, CustomRequestUpdated::class, 1);
    }

    public function test_reminder_and_cancellation_emails_link_to_the_order(): void
    {
        $customer = User::factory()->make();
        $url = route('account.orders.show', 'FH-1001');

        $reminder = (new OrderPaymentReminder('FH-1001', '₦90,000.00', 6))->toMail($customer);
        $cancellation = (new UnpaidOrderCancelled('FH-1001', 'Payment was not completed in time.'))->toMail($customer);

        $this->assertSame('Complete payment for your Asonex order', $reminder->subject);
        $this->assertSame($url, $reminder->actionUrl);
        $this->assertStringContainsString('₦90,000.00', (string) $reminder->render());
        $this->assertSame('Your unpaid Asonex order was cancelled', $cancellation->subject);
        $this->assertSame($url, $cancellation->actionUrl);
        $this->assertStringContainsString('Payment was not completed in time.', (string) $cancellation->render());
    }

    public function test_unpaid_order_is_kept_within_its_payment_window(): void
    {
        $variant = $this->publishedVariant(stock: 6);
        $order = $this->placeOrder($variant, 2, FulfilmentMethod::Pickup);
        $this->travel(23)->hours();

        $this->artisan('orders:cancel-unpaid')->assertSuccessful();

        $this->assertSame(OrderStatus::AwaitingPayment, $order->refresh()->status);
        $this->assertSame(4, $variant->refresh()->stock_quantity);
    }

    public function test_paid_order_is_never_cancelled(): void
    {
        $variant = $this->publishedVariant(stock: 6);
        $order = $this->placeOrder($variant, 2, FulfilmentMethod::Pickup);
        $order->update(['payment_status' => PaymentStatus::Paid, 'status' => OrderStatus::Confirmed]);
        $order->update(['payment_reminder_sent_at' => now()->addHours(18)]);
        $this->travel(25)->hours();

        $this->artisan('orders:cancel-unpaid')->assertSuccessful();

        $this->assertSame(OrderStatus::Confirmed, $order->refresh()->status);
        $this->assertSame(4, $variant->refresh()->stock_quantity);
    }

    public function test_order_waiting_for_a_delivery_quote_expires_after_the_longer_window(): void
    {
        $variant = $this->publishedVariant(stock: 6);
        $order = $this->placeOrder($variant, 2, FulfilmentMethod::CourierDelivery);

        $this->travel(25)->hours();
        $this->artisan('orders:cancel-unpaid')->assertSuccessful();
        $this->assertSame(OrderStatus::AwaitingDeliveryQuote, $order->refresh()->status);

        Notification::fake();
        $this->travel(2)->days();
        $this->artisan('orders:cancel-unpaid')->assertSuccessful();
        $this->assertSame(OrderStatus::Cancelled, $order->refresh()->status);
        Notification::assertSentTo($order->user, UnpaidOrderCancelled::class, fn (UnpaidOrderCancelled $notification): bool => $notification->reason === 'Delivery was not agreed in time, so the reserved items were released.');
        $this->assertSame(6, $variant->refresh()->stock_quantity);
    }

    public function test_a_recently_accepted_delivery_quote_restarts_the_payment_window(): void
    {
        $variant = $this->publishedVariant(stock: 6);
        $order = $this->placeOrder($variant, 2, FulfilmentMethod::CourierDelivery);
        $this->travel(3)->days();
        $designerOrder = $order->designerOrders()->sole();
        $designerOrder->update(['status' => OrderStatus::AwaitingPayment]);
        $designerOrder->deliveryQuote->update(['quoted_at' => now()->subDay(), 'accepted_at' => now()]);
        $order->update(['status' => OrderStatus::AwaitingPayment]);

        $this->artisan('orders:cancel-unpaid')->assertSuccessful();

        $this->assertSame(OrderStatus::AwaitingPayment, $order->refresh()->status);
    }

    public function test_a_payment_missed_by_the_webhook_is_confirmed_instead_of_cancelled(): void
    {
        config()->set('services.paystack.secret_key', 'sk_test_secret');
        config()->set('services.paystack.base_url', 'https://api.paystack.co');
        $variant = $this->publishedVariant(stock: 6);
        $order = $this->placeOrder($variant, 2, FulfilmentMethod::Pickup);
        $payment = PaymentTransaction::factory()->for($order)->create([
            'reference' => 'FH-PAY-MISSED1001',
            'status' => PaymentTransactionStatus::Initialized,
            'amount_minor' => $order->total_minor,
        ]);
        Http::preventStrayRequests();
        Http::fake(['https://api.paystack.co/transaction/verify/FH-PAY-MISSED1001' => Http::response([
            'status' => true,
            'data' => [
                'id' => 4099260516,
                'status' => 'success',
                'reference' => 'FH-PAY-MISSED1001',
                'amount' => $order->total_minor,
                'currency' => 'NGN',
                'paid_at' => '2026-11-27T10:30:00.000Z',
                'gateway_response' => 'Successful',
            ],
        ])]);
        $order->update(['payment_reminder_sent_at' => now()->addHours(18)]);
        $this->travel(25)->hours();

        $this->artisan('orders:cancel-unpaid')->assertSuccessful();

        $this->assertSame(PaymentStatus::Paid, $order->refresh()->payment_status);
        $this->assertSame(OrderStatus::Confirmed, $order->status);
        $this->assertSame(PaymentTransactionStatus::Successful, $payment->refresh()->status);
        $this->assertSame(4, $variant->refresh()->stock_quantity);
    }

    public function test_order_is_kept_when_the_payment_provider_cannot_be_reached(): void
    {
        config()->set('services.paystack.secret_key', 'sk_test_secret');
        config()->set('services.paystack.base_url', 'https://api.paystack.co');
        $variant = $this->publishedVariant(stock: 6);
        $order = $this->placeOrder($variant, 2, FulfilmentMethod::Pickup);
        PaymentTransaction::factory()->for($order)->create(['status' => PaymentTransactionStatus::Initialized]);
        Http::preventStrayRequests();
        Http::fake(['https://api.paystack.co/*' => Http::response([], 503)]);
        $order->update(['payment_reminder_sent_at' => now()->addHours(18)]);
        $this->travel(25)->hours();

        $this->artisan('orders:cancel-unpaid')->assertSuccessful();

        $this->assertSame(OrderStatus::AwaitingPayment, $order->refresh()->status);
        $this->assertSame(4, $variant->refresh()->stock_quantity);
    }

    private function remindThenExpire(): void
    {
        $this->travel(18)->hours();
        $this->artisan('orders:cancel-unpaid')->assertSuccessful();
        $this->travel(6)->hours();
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
