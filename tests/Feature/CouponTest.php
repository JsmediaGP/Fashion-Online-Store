<?php

namespace Tests\Feature;

use App\Actions\Designers\ReviewDesignerApplication;
use App\Actions\Designers\SubmitDesignerApplication;
use App\Enums\CouponType;
use App\Enums\FulfilmentMethod;
use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\DesignerProfile;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\CartService;
use App\Services\DesignerOrderWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CouponTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_percentage_coupon_reduces_only_the_platform_fee(): void
    {
        [$customer, $variant, $profile] = $this->cartWith(2);
        Coupon::factory()->create(['code' => 'HALF', 'value' => 50]);

        $this->actingAs($customer)->post(route('checkout.store'), $this->checkout($profile, ['coupon_code' => ' half ']))->assertSessionHasNoErrors();

        $order = Order::query()->sole();
        $this->assertSame(9000000, $order->subtotal_minor);
        $this->assertSame(225000, $order->platform_fee_minor);
        $this->assertSame(225000, $order->fee_discount_minor);
        $this->assertSame(9000000 + 225000, $order->total_minor);
        $this->assertSame(9000000, $order->designerOrders()->sole()->total_minor);
        $this->assertSame(225000, $order->couponRedemption->discount_minor);
    }

    public function test_a_fixed_coupon_never_takes_more_than_the_fee(): void
    {
        [$customer, , $profile] = $this->cartWith(1);
        Coupon::factory()->create(['code' => 'BIG', 'type' => CouponType::Fixed, 'value' => 99900000]);

        $this->actingAs($customer)->post(route('checkout.store'), $this->checkout($profile, ['coupon_code' => 'BIG']))->assertSessionHasNoErrors();

        $order = Order::query()->sole();
        $this->assertSame(0, $order->platform_fee_minor);
        $this->assertSame(4500000, $order->total_minor);
    }

    /** @param array<string, mixed> $coupon */
    #[DataProvider('unusableCoupons')]
    public function test_unusable_coupons_are_refused(array $coupon, string $message): void
    {
        [$customer, , $profile] = $this->cartWith(1);
        Coupon::factory()->create(['code' => 'NOPE', ...$coupon]);

        $this->actingAs($customer)->post(route('checkout.store'), $this->checkout($profile, ['coupon_code' => 'NOPE']))->assertSessionHasErrors(['coupon_code' => $message]);

        $this->assertDatabaseEmpty('orders');
        $this->assertSame(1, $customer->cart->items()->count());
    }

    /** @return array<string, array{array<string, mixed>, string}> */
    public static function unusableCoupons(): array
    {
        return [
            'switched off' => [['is_active' => false], 'This coupon code is not valid.'],
            'not started' => [['starts_at' => now()->addDay()], 'This coupon cannot be used yet.'],
            'expired' => [['ends_at' => now()->subMinute()], 'This coupon has expired.'],
            'order too small' => [['minimum_order_minor' => 9000000], 'This coupon needs items worth at least ₦90,000.'],
        ];
    }

    public function test_an_unknown_code_is_refused(): void
    {
        [$customer, , $profile] = $this->cartWith(1);

        $this->actingAs($customer)->post(route('checkout.store'), $this->checkout($profile, ['coupon_code' => 'MISSING']))->assertSessionHasErrors(['coupon_code' => 'This coupon code is not valid.']);
    }

    public function test_each_customer_can_use_a_coupon_once_and_the_total_is_limited(): void
    {
        $coupon = Coupon::factory()->create(['code' => 'ONCE', 'max_redemptions' => 2]);
        [$first, $variant, $profile] = $this->cartWith(1);

        $this->actingAs($first)->post(route('checkout.store'), $this->checkout($profile, ['coupon_code' => 'ONCE']))->assertSessionHasNoErrors();
        app(CartService::class)->add($first, $variant, 1);
        $this->actingAs($first)->post(route('checkout.store'), $this->checkout($profile, ['coupon_code' => 'ONCE']))->assertSessionHasErrors(['coupon_code' => 'You have already used this coupon.']);

        $second = User::factory()->create();
        app(CartService::class)->add($second, $variant, 1);
        $this->actingAs($second)->post(route('checkout.store'), $this->checkout($profile, ['coupon_code' => 'ONCE']))->assertSessionHasNoErrors();

        $third = User::factory()->create();
        app(CartService::class)->add($third, $variant, 1);
        $this->actingAs($third)->post(route('checkout.store'), $this->checkout($profile, ['coupon_code' => 'ONCE']))->assertSessionHasErrors(['coupon_code' => 'This coupon has been fully used.']);
        $this->assertSame(2, $coupon->redemptions()->count());
    }

    public function test_an_order_cancelled_before_payment_gives_the_coupon_back(): void
    {
        [$customer, $variant, $profile] = $this->cartWith(1);
        Coupon::factory()->create(['code' => 'BACK']);
        $this->actingAs($customer)->post(route('checkout.store'), $this->checkout($profile, ['coupon_code' => 'BACK']));
        Order::query()->sole()->update(['status' => OrderStatus::Cancelled]);

        app(CartService::class)->add($customer, $variant, 1);
        $this->actingAs($customer)->post(route('checkout.store'), $this->checkout($profile, ['coupon_code' => 'BACK']))->assertSessionHasNoErrors();
    }

    public function test_cancelling_part_of_an_unpaid_order_keeps_the_discount_within_the_new_fee(): void
    {
        $order = Order::factory()->create(['subtotal_minor' => 9000000, 'platform_fee_minor' => 0, 'fee_discount_minor' => 450000, 'total_minor' => 9000000]);
        $order->designerOrders()->create(['reference' => 'X-01', 'designer_brand_name' => 'A', 'status' => OrderStatus::AwaitingPayment, 'fulfilment_method' => FulfilmentMethod::Pickup, 'subtotal_minor' => 1000000, 'delivery_fee_minor' => 0, 'total_minor' => 1000000]);

        app(DesignerOrderWorkflow::class)->synchronizeUnpaidTotals($order);

        $order->refresh();
        $this->assertSame(50000, $order->fee_discount_minor);
        $this->assertSame(0, $order->platform_fee_minor);
        $this->assertSame(1000000, $order->total_minor);
    }

    public function test_checkout_can_preview_a_coupon(): void
    {
        [$customer] = $this->cartWith(2);
        Coupon::factory()->create(['code' => 'HALF', 'value' => 50]);

        $this->actingAs($customer)->postJson(route('checkout.coupon'), ['coupon_code' => 'half'])
            ->assertOk()
            ->assertJson(['code' => 'HALF', 'fee_after_discount' => '₦2,250.00', 'discount' => '−₦2,250.00', 'total' => '₦92,250.00']);
        $this->actingAs($customer)->postJson(route('checkout.coupon'), ['coupon_code' => 'nothing'])->assertUnprocessable()->assertJsonValidationErrors('coupon_code');
    }

    public function test_administrators_create_and_switch_off_coupons(): void
    {
        $administrator = User::factory()->administrator()->create();

        Livewire::actingAs($administrator)->test('pages::admin.coupons.index')
            ->set('code', 'welcome-10')->set('type', 'fixed')->set('value', '1000')->set('minimum_order', '20000')
            ->call('create')->assertHasNoErrors()
            ->set('code', 'WELCOME-10')->set('value', '5')->call('create')->assertHasErrors('code')
            ->set('code', 'BAD CODE!')->call('create')->assertHasErrors('code')
            ->set('code', 'TOOMUCH')->set('type', 'percent')->set('value', '150')->call('create')->assertHasErrors('value');

        $coupon = Coupon::query()->sole();
        $this->assertSame(['WELCOME-10', 100000, 2000000], [$coupon->code, $coupon->value, $coupon->minimum_order_minor]);

        Livewire::actingAs($administrator)->test('pages::admin.coupons.index')->call('toggle', $coupon->id);
        $this->assertFalse($coupon->refresh()->is_active);
    }

    public function test_staff_cannot_manage_coupons(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Staff]))->get(route('admin.coupons.index'))->assertForbidden();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function checkout(DesignerProfile $profile, array $overrides = []): array
    {
        return ['contact_name' => 'Ada', 'contact_email' => 'ada@example.com', 'contact_phone' => '+2348011112222', 'fulfilment_methods' => [$profile->id => FulfilmentMethod::Pickup->value], 'accept_terms' => '1', ...$overrides];
    }

    /** @return array{User, ProductVariant, DesignerProfile} */
    private function cartWith(int $quantity): array
    {
        $application = app(SubmitDesignerApplication::class)->handle(User::factory()->create(), [
            'brand_name' => 'Ayo Stitches', 'business_phone' => '+2348012345678', 'city' => 'Ikeja', 'state' => 'Lagos', 'years_experience' => 5,
            'categories' => ['Ready-to-wear'], 'bio' => 'A Nigerian fashion studio creating contemporary ready-to-wear and carefully finished occasion pieces.',
            'portfolio_url' => null, 'instagram_handle' => null,
        ]);
        $profile = $this->withPayoutDetails(app(ReviewDesignerApplication::class)->approve($application, User::factory()->administrator()->create()));
        $profile->update(['is_published' => true, 'pickup_available' => true, 'pickup_address' => '14 Fashion Street, Ikeja']);
        $product = Product::query()->create([
            'designer_profile_id' => $profile->id, 'category_id' => Category::query()->create(['name' => 'Dresses', 'slug' => 'dresses', 'is_active' => true])->id,
            'status' => ProductStatus::Published, 'type' => ProductType::ReadyToWear, 'name' => 'Adire Wrap Dress', 'slug' => 'adire-wrap-dress',
            'description' => 'A contemporary wrap dress cut from hand-dyed adire cotton with a soft waist tie.', 'price_minor' => 4500000, 'currency' => 'NGN', 'published_at' => now(),
        ]);
        $variant = $product->variants()->create(['sku' => 'AYO-M', 'size' => 'M', 'color_name' => 'Indigo', 'color_hex' => '#243b6b', 'stock_quantity' => 20, 'low_stock_threshold' => 2, 'is_active' => true]);
        $customer = User::factory()->create();
        app(CartService::class)->add($customer, $variant, $quantity);

        return [$customer, $variant, $profile->refresh()];
    }
}
