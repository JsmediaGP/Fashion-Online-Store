<?php

namespace Tests\Feature;

use App\Actions\Designers\ReviewDesignerApplication;
use App\Actions\Designers\SubmitDesignerApplication;
use App\Enums\DeliveryQuoteStatus;
use App\Enums\FulfilmentMethod;
use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Models\Category;
use App\Models\DeliveryAddress;
use App\Models\DesignerProfile;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('checkout.index'))->assertRedirect(route('login'));
    }

    public function test_designer_is_redirected_from_customer_checkout(): void
    {
        $designer = User::factory()->designer()->create();

        $this->actingAs($designer)->get(route('checkout.index'))->assertRedirect(route('dashboard'));
    }

    public function test_designer_cannot_place_a_customer_order(): void
    {
        $designer = User::factory()->designer()->create();

        $this->actingAs($designer)
            ->post(route('checkout.store'), [])
            ->assertForbidden();

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_customer_with_an_empty_cart_returns_to_the_cart(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->get(route('checkout.index'))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('status', 'Add something to your cart before checking out.');
    }

    public function test_checkout_displays_cart_and_designer_fulfilment_options(): void
    {
        [$product, $variant, $profile] = $this->publishedProduct();
        $customer = User::factory()->create();
        app(CartService::class)->add($customer, $variant, 2);

        $this->actingAs($customer)
            ->get(route('checkout.index'))
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee($profile->brand_name)
            ->assertSee('Local rider')
            ->assertSee('Terminal / park waybill')
            ->assertSee('Courier / logistics')
            ->assertSee('Designer pickup')
            ->assertSee('₦90,000.00');
    }

    public function test_delivery_requires_a_complete_address(): void
    {
        [, $variant, $profile] = $this->publishedProduct();
        $customer = User::factory()->create();
        app(CartService::class)->add($customer, $variant, 1);

        $this->actingAs($customer)
            ->from(route('checkout.index'))
            ->post(route('checkout.store'), $this->checkoutData($profile, FulfilmentMethod::LocalDelivery, [
                'address_line_one' => null,
                'city' => null,
                'state' => null,
            ]))
            ->assertRedirect(route('checkout.index'))
            ->assertSessionHasErrors([
                'address_line_one' => 'The address line one field is required.',
                'city' => 'The city field is required.',
                'state' => 'The state field is required.',
            ]);

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_an_order_requires_agreeing_to_the_terms(): void
    {
        [, $variant, $profile] = $this->publishedProduct(stock: 6);
        $customer = User::factory()->create();
        app(CartService::class)->add($customer, $variant, 1);

        $this->actingAs($customer)
            ->post(route('checkout.store'), $this->checkoutData($profile, FulfilmentMethod::Pickup, ['accept_terms' => null]))
            ->assertSessionHasErrors(['accept_terms' => 'Tick the box to agree to the terms and returns policy.']);

        $this->assertDatabaseEmpty('orders');
    }

    public function test_customer_can_place_a_delivery_order(): void
    {
        [$product, $variant, $profile] = $this->publishedProduct(stock: 6);
        $customer = User::factory()->create();
        app(CartService::class)->add($customer, $variant, 2);

        $response = $this->actingAs($customer)
            ->post(route('checkout.store'), $this->checkoutData($profile, FulfilmentMethod::LocalDelivery));

        $order = Order::query()->sole();
        $response
            ->assertRedirect(route('account.orders.show', $order->order_number))
            ->assertSessionHas('status', 'Your order was created. The designer will send the delivery quote before payment.');
        $this->assertSame($customer->id, $order->user_id);
        $this->assertSame(OrderStatus::AwaitingDeliveryQuote, $order->status);
        $this->assertSame(9000000, $order->subtotal_minor);
        $this->assertSame('customer@example.com', $order->contact_email);
        $this->assertDatabaseHas('designer_orders', [
            'order_id' => $order->id,
            'designer_profile_id' => $profile->id,
            'designer_brand_name' => 'Ayo Stitches',
            'status' => OrderStatus::AwaitingDeliveryQuote->value,
            'fulfilment_method' => FulfilmentMethod::LocalDelivery->value,
            'total_minor' => 9000000,
        ]);
        $this->assertDatabaseHas('delivery_quotes', [
            'status' => DeliveryQuoteStatus::Requested->value,
            'fulfilment_method' => FulfilmentMethod::LocalDelivery->value,
            'origin_state' => 'Lagos',
            'origin_city' => 'Ikeja',
            'destination_state' => 'Lagos',
            'destination_city' => 'Ikeja',
        ]);
        $this->assertDatabaseHas('order_items', [
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'product_name' => 'Adire Wrap Dress',
            'sku' => 'AYO-DRESS-M-INDIGO',
            'quantity' => 2,
            'line_total_minor' => 9000000,
        ]);
        $this->assertSame(4, $variant->refresh()->stock_quantity);
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_checkout_can_save_the_address_and_records_the_policy_version(): void
    {
        [, $variant, $profile] = $this->publishedProduct();
        $customer = User::factory()->create();
        app(CartService::class)->add($customer, $variant, 1);

        $this->actingAs($customer)->post(route('checkout.store'), $this->checkoutData($profile, FulfilmentMethod::CourierDelivery, ['save_address' => '1']))->assertSessionHasNoErrors();

        $order = Order::query()->sole();
        $this->assertSame(config('marketplace.policy_version'), $order->policy_version);
        $this->assertSame($order->address_line_one, $customer->deliveryAddresses()->sole()->address_line_one);
    }

    public function test_checkout_offers_only_the_customers_own_saved_addresses(): void
    {
        [, $variant] = $this->publishedProduct();
        $customer = User::factory()->create();
        app(CartService::class)->add($customer, $variant, 1);
        $own = DeliveryAddress::factory()->for($customer)->create();
        $other = DeliveryAddress::factory()->create();

        $this->actingAs($customer)->get(route('checkout.index'))->assertSee($own->address_line_one)->assertDontSee($other->address_line_one);
    }

    public function test_customer_can_choose_pickup_without_a_delivery_address(): void
    {
        [, $variant, $profile] = $this->publishedProduct();
        $customer = User::factory()->create();
        app(CartService::class)->add($customer, $variant, 1);

        $response = $this->actingAs($customer)
            ->post(route('checkout.store'), $this->checkoutData($profile, FulfilmentMethod::Pickup, [
                'address_line_one' => null,
                'city' => null,
                'state' => null,
            ]));

        $order = Order::query()->sole();
        $response->assertRedirect(route('account.orders.show', $order->order_number));
        $this->assertDatabaseHas('designer_orders', [
            'order_id' => $order->id,
            'fulfilment_method' => FulfilmentMethod::Pickup->value,
            'pickup_address' => '14 Fashion Street, Ikeja, Lagos',
        ]);
        $this->assertNull($order->address_line_one);
    }

    public function test_stock_change_rejects_order_without_clearing_the_cart(): void
    {
        [, $variant, $profile] = $this->publishedProduct(stock: 2);
        $customer = User::factory()->create();
        app(CartService::class)->add($customer, $variant, 2);
        $variant->update(['stock_quantity' => 1]);

        $this->actingAs($customer)
            ->from(route('checkout.index'))
            ->post(route('checkout.store'), $this->checkoutData($profile, FulfilmentMethod::LocalDelivery))
            ->assertRedirect(route('checkout.index'))
            ->assertSessionHasErrors(['cart' => 'Only 1 unit of Adire Wrap Dress is available.']);

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseHas('cart_items', ['quantity' => 2]);
        $this->assertSame(1, $variant->refresh()->stock_quantity);
    }

    /** @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private function checkoutData(DesignerProfile $profile, FulfilmentMethod $method, array $overrides = []): array
    {
        return array_merge([
            'contact_name' => 'Ada Customer',
            'contact_email' => 'Customer@Example.com',
            'contact_phone' => '+2348011112222',
            'fulfilment_methods' => [$profile->id => $method->value],
            'accept_terms' => '1',
            'address_line_one' => '12 Allen Avenue',
            'address_line_two' => 'Near the roundabout',
            'city' => 'Ikeja',
            'state' => 'Lagos',
            'delivery_instructions' => 'Call on arrival.',
            'customer_note' => 'Please package carefully.',
        ], $overrides);
    }

    /** @return array{Product, ProductVariant, DesignerProfile} */
    private function publishedProduct(int $stock = 8): array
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

        return [$product, $variant, $profile];
    }
}
