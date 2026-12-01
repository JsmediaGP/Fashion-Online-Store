<?php

namespace Tests\Feature;

use App\Actions\Designers\ReviewDesignerApplication;
use App\Actions\Designers\SubmitDesignerApplication;
use App\Enums\DeliveryQuoteStatus;
use App\Enums\FulfilmentMethod;
use App\Enums\OrderStatus;
use App\Models\DeliveryQuote;
use App\Models\DesignerOrder;
use App\Models\DesignerProfile;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeliveryQuoteWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_owner_designer_can_submit_a_terminal_delivery_quote(): void
    {
        [$customer, $profile, $order, $designerOrder, $quote] = $this->deliveryOrder(
            FulfilmentMethod::TerminalDelivery,
        );

        $this->actingAs($profile->user)
            ->patch(route('designer.orders.delivery-quote.update', $designerOrder->reference), [
                'provider_name' => 'God Is Good Motors',
                'service_name' => 'Terminal waybill',
                'origin_terminal' => 'Ikeja terminal',
                'destination_terminal' => 'Ile-Ife central park',
                'delivery_fee' => '2500.00',
                'packaging_fee' => '500',
                'estimated_min_days' => 1,
                'estimated_max_days' => 2,
                'expires_at' => now()->addDays(3)->toDateString(),
                'designer_note' => 'Bring a valid ID when collecting the parcel.',
            ])
            ->assertRedirect(route('designer.orders.show', $designerOrder->reference))
            ->assertSessionHas('status', 'Delivery quote sent to the customer.');

        $quote->refresh();
        $this->assertSame(DeliveryQuoteStatus::Quoted, $quote->status);
        $this->assertSame(250000, $quote->delivery_fee_minor);
        $this->assertSame(50000, $quote->packaging_fee_minor);
        $this->assertSame(300000, $quote->total_fee_minor);
        $this->assertSame('Ile-Ife central park', $quote->destination_terminal);
        $this->assertSame(1, $quote->revision);
        $this->assertSame(OrderStatus::AwaitingDeliveryQuote, $order->refresh()->status);
        $this->assertSame($customer->id, $order->user_id);
    }

    public function test_accepting_a_delivery_quote_does_not_revive_a_cancelled_order(): void
    {
        [$customer, , $order, $designerOrder, $quote] = $this->deliveryOrder(
            FulfilmentMethod::CourierDelivery,
            [
                'status' => DeliveryQuoteStatus::Quoted,
                'total_fee_minor' => 400000,
                'expires_at' => now()->addDays(3),
                'quoted_at' => now(),
            ],
        );
        $order->update(['status' => OrderStatus::Cancelled]);
        $designerOrder->update(['status' => OrderStatus::Cancelled]);

        $this->actingAs($customer)
            ->post(route('account.orders.delivery-quotes.accept', [$order->order_number, $quote]))
            ->assertSessionHasErrors(['delivery_quote' => 'This order is no longer waiting for a delivery quote.']);

        $this->assertSame(OrderStatus::Cancelled, $designerOrder->refresh()->status);
        $this->assertSame(OrderStatus::Cancelled, $order->refresh()->status);
        $this->assertSame(DeliveryQuoteStatus::Quoted, $quote->refresh()->status);
    }

    public function test_designer_cannot_quote_another_designers_order(): void
    {
        [, , , $designerOrder] = $this->deliveryOrder(FulfilmentMethod::CourierDelivery);
        $otherDesigner = $this->designer('Other Label', 'Abuja', 'Federal Capital Territory');

        $this->actingAs($otherDesigner->user)
            ->patch(route('designer.orders.delivery-quote.update', $designerOrder->reference), $this->quoteData())
            ->assertNotFound();
    }

    public function test_customer_can_accept_quote_and_delivery_fee_is_added_to_the_order(): void
    {
        [$customer, , $order, $designerOrder, $quote] = $this->deliveryOrder(
            FulfilmentMethod::CourierDelivery,
            [
                'status' => DeliveryQuoteStatus::Quoted,
                'provider_name' => 'GIG Logistics',
                'delivery_fee_minor' => 350000,
                'packaging_fee_minor' => 50000,
                'total_fee_minor' => 400000,
                'estimated_min_days' => 2,
                'estimated_max_days' => 4,
                'expires_at' => now()->addDays(3),
                'quoted_at' => now(),
            ],
        );

        $this->actingAs($customer)
            ->post(route('account.orders.delivery-quotes.accept', [$order->order_number, $quote]))
            ->assertRedirect(route('account.orders.show', $order->order_number))
            ->assertSessionHas('status', 'Delivery quote accepted. You can now complete payment.');

        $this->assertSame(DeliveryQuoteStatus::Accepted, $quote->refresh()->status);
        $this->assertSame(OrderStatus::AwaitingPayment, $designerOrder->refresh()->status);
        $this->assertSame(400000, $designerOrder->delivery_fee_minor);
        $this->assertSame(4900000, $designerOrder->total_minor);
        $this->assertSame(OrderStatus::AwaitingPayment, $order->refresh()->status);
        $this->assertSame(400000, $order->delivery_fee_minor);
        $this->assertSame(4900000, $order->total_minor);
    }

    public function test_customer_cannot_accept_another_customers_quote(): void
    {
        [, , $order, , $quote] = $this->deliveryOrder(
            FulfilmentMethod::LocalDelivery,
            [
                'status' => DeliveryQuoteStatus::Quoted,
                'expires_at' => now()->addDay(),
                'quoted_at' => now(),
            ],
        );

        $this->actingAs(User::factory()->create())
            ->post(route('account.orders.delivery-quotes.accept', [$order->order_number, $quote]))
            ->assertNotFound();

        $this->assertSame(DeliveryQuoteStatus::Quoted, $quote->refresh()->status);
    }

    public function test_expired_quote_cannot_be_accepted(): void
    {
        [$customer, , $order, , $quote] = $this->deliveryOrder(
            FulfilmentMethod::CourierDelivery,
            [
                'status' => DeliveryQuoteStatus::Quoted,
                'expires_at' => now()->subMinute(),
                'quoted_at' => now()->subDays(2),
            ],
        );

        $this->actingAs($customer)
            ->from(route('account.orders.show', $order->order_number))
            ->post(route('account.orders.delivery-quotes.accept', [$order->order_number, $quote]))
            ->assertRedirect(route('account.orders.show', $order->order_number))
            ->assertSessionHasErrors([
                'delivery_quote' => 'This delivery quote has expired. Ask the designer for a new quote.',
            ]);

        $this->assertSame(DeliveryQuoteStatus::Expired, $quote->refresh()->status);
        $this->assertSame(OrderStatus::AwaitingDeliveryQuote, $order->refresh()->status);
    }

    public function test_payment_cannot_start_until_delivery_quote_is_accepted(): void
    {
        [$customer, , $order] = $this->deliveryOrder(FulfilmentMethod::CourierDelivery);

        $this->actingAs($customer)
            ->from(route('account.orders.show', $order->order_number))
            ->post(route('account.orders.payment.store', $order->order_number), [
                'payment_email' => $customer->email,
            ])
            ->assertRedirect(route('account.orders.show', $order->order_number))
            ->assertSessionHasErrors([
                'payment' => 'Accept every delivery quote before starting payment.',
            ]);

        $this->assertDatabaseCount('payment_transactions', 0);
    }

    /**
     * @param  array<string, mixed>  $quoteOverrides
     * @return array{User, DesignerProfile, Order, DesignerOrder, DeliveryQuote}
     */
    private function deliveryOrder(FulfilmentMethod $method, array $quoteOverrides = []): array
    {
        $customer = User::factory()->create(['email' => fake()->unique()->userName().'@gmail.com']);
        $profile = $this->designer('Ayo Stitches', 'Ikeja', 'Lagos');
        $order = Order::factory()->for($customer)->create([
            'status' => OrderStatus::AwaitingDeliveryQuote,
            'subtotal_minor' => 4500000,
            'delivery_fee_minor' => 0,
            'total_minor' => 4500000,
            'city' => 'Ile-Ife',
            'state' => 'Osun',
        ]);
        $designerOrder = DesignerOrder::factory()->for($order)->create([
            'designer_profile_id' => $profile->id,
            'designer_brand_name' => $profile->brand_name,
            'status' => OrderStatus::AwaitingDeliveryQuote,
            'fulfilment_method' => $method,
            'subtotal_minor' => 4500000,
            'delivery_fee_minor' => 0,
            'total_minor' => 4500000,
        ]);
        $quote = DeliveryQuote::factory()->for($designerOrder)->create(array_merge([
            'fulfilment_method' => $method,
            'origin_state' => 'Lagos',
            'origin_city' => 'Ikeja',
            'destination_state' => 'Osun',
            'destination_city' => 'Ile-Ife',
        ], $quoteOverrides));

        return [$customer, $profile, $order, $designerOrder, $quote];
    }

    private function designer(string $brandName, string $city, string $state): DesignerProfile
    {
        $designer = User::factory()->create();
        $administrator = User::factory()->administrator()->create();
        $application = app(SubmitDesignerApplication::class)->handle($designer, [
            'brand_name' => $brandName,
            'business_phone' => '+2348012345678',
            'city' => $city,
            'state' => $state,
            'years_experience' => 5,
            'categories' => ['Ready-to-wear'],
            'bio' => 'A Nigerian fashion studio creating contemporary ready-to-wear and carefully finished occasion pieces.',
            'portfolio_url' => 'https://example.com/portfolio',
            'instagram_handle' => '@designer',
        ]);

        return $this->withPayoutDetails(app(ReviewDesignerApplication::class)->approve($application, $administrator));
    }

    /** @return array<string, mixed> */
    private function quoteData(): array
    {
        return [
            'provider_name' => 'GIG Logistics',
            'service_name' => 'Standard delivery',
            'delivery_fee' => '3500',
            'packaging_fee' => '500',
            'estimated_min_days' => 2,
            'estimated_max_days' => 4,
            'expires_at' => now()->addDays(3)->toDateString(),
        ];
    }
}
