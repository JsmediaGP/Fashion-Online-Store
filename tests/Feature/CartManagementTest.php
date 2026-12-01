<?php

namespace Tests\Feature;

use App\Actions\Designers\ReviewDesignerApplication;
use App\Actions\Designers\SubmitDesignerApplication;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CartManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_prompted_to_sign_in_before_adding_a_product(): void
    {
        [$product] = $this->publishedProduct();

        Livewire::test('products.add-to-cart', ['product' => $product])
            ->assertSee('Sign in to add to cart');
    }

    public function test_customer_can_choose_quantity_before_adding_to_cart(): void
    {
        [$product, $variant] = $this->publishedProduct();
        $customer = User::factory()->create();

        Livewire::actingAs($customer)
            ->test('products.add-to-cart', ['product' => $product])
            ->set('form.variantId', $variant->id)
            ->call('increaseQuantity')
            ->assertSet('form.quantity', 2)
            ->assertSee('Add 2 to cart')
            ->call('add')
            ->assertHasNoErrors();

        $this->assertSame(2, CartItem::query()->sole()->quantity);
    }

    public function test_authenticated_customer_can_add_a_variant_to_their_bag(): void
    {
        [$product, $variant] = $this->publishedProduct();
        $customer = User::factory()->create();

        Livewire::actingAs($customer)
            ->test('products.add-to-cart', ['product' => $product])
            ->set('form.variantId', $variant->id)
            ->set('form.quantity', 2)
            ->call('add')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('carts', ['user_id' => $customer->id]);
        $this->assertDatabaseHas('cart_items', [
            'product_variant_id' => $variant->id,
            'quantity' => 2,
        ]);
    }

    public function test_adding_the_same_variant_increases_one_existing_line(): void
    {
        [$product, $variant] = $this->publishedProduct(stock: 10);
        $customer = User::factory()->create();
        $component = Livewire::actingAs($customer)
            ->test('products.add-to-cart', ['product' => $product])
            ->set('form.variantId', $variant->id)
            ->set('form.quantity', 1)
            ->call('add');

        $component
            ->set('form.quantity', 2)
            ->call('add')
            ->assertHasNoErrors();

        $this->assertSame(1, CartItem::query()->count());
        $this->assertSame(3, CartItem::query()->sole()->quantity);
    }

    public function test_customer_cannot_add_more_units_than_available_stock(): void
    {
        [$product, $variant] = $this->publishedProduct(stock: 2);
        $customer = User::factory()->create();

        Livewire::actingAs($customer)
            ->test('products.add-to-cart', ['product' => $product])
            ->set('form.variantId', $variant->id)
            ->set('form.quantity', 3)
            ->call('add')
            ->assertHasErrors(['form.quantity'])
            ->assertSee('Only 2 units are currently available.');

        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_unpublished_product_cannot_be_added_from_a_stale_page(): void
    {
        [$product, $variant] = $this->publishedProduct();
        $customer = User::factory()->create();
        $component = Livewire::actingAs($customer)
            ->test('products.add-to-cart', ['product' => $product])
            ->set('form.variantId', $variant->id);
        $product->update(['status' => ProductStatus::Draft, 'published_at' => null]);

        $component
            ->call('add')
            ->assertHasErrors(['form.variantId'])
            ->assertSee('This option is no longer available for purchase.');

        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_guest_is_redirected_from_the_bag_page(): void
    {
        $this->get(route('cart.index'))
            ->assertRedirect(route('login'));
    }

    public function test_bag_page_displays_items_and_calculated_subtotal(): void
    {
        [$product, $variant] = $this->publishedProduct();
        $customer = User::factory()->create();
        app(CartService::class)->add($customer, $variant, 2);

        Livewire::actingAs($customer)
            ->test('pages::cart.index')
            ->assertSee($product->name)
            ->assertSee('Size M')
            ->assertSee('₦90,000.00');
    }

    public function test_cart_page_uses_the_marketplace_layout_without_customer_sidebar(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Shopping cart')
            ->assertSee('Continue shopping')
            ->assertDontSee('Dashboard')
            ->assertDontSee('Designer application');
    }

    public function test_cart_indicator_displays_total_quantity(): void
    {
        [, $variant] = $this->publishedProduct();
        $customer = User::factory()->create();
        app(CartService::class)->add($customer, $variant, 2);

        Livewire::actingAs($customer)
            ->test('cart.indicator')
            ->assertSeeHtml('aria-label="Shopping cart with 2 items"')
            ->assertSee('2');
    }

    public function test_customer_can_change_quantity_and_remove_their_item(): void
    {
        [, $variant] = $this->publishedProduct(stock: 8);
        $customer = User::factory()->create();
        $item = app(CartService::class)->add($customer, $variant, 2);

        $component = Livewire::actingAs($customer)
            ->test('pages::cart.index')
            ->call('increase', $item->id)
            ->assertHasNoErrors();

        $this->assertSame(3, $item->refresh()->quantity);

        $component->call('remove', $item->id);

        $this->assertModelMissing($item);
    }

    public function test_customer_cannot_modify_another_customers_cart_item(): void
    {
        [, $variant] = $this->publishedProduct();
        $owner = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $item = app(CartService::class)->add($owner, $variant, 1);

        Livewire::actingAs($otherCustomer)
            ->test('pages::cart.index')
            ->call('increase', $item->id)
            ->assertNotFound();

        $this->assertSame(1, $item->refresh()->quantity);
    }

    /** @return array{Product, ProductVariant} */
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
        $profile->update(['is_published' => true, 'published_at' => now()]);
        $category = Category::create(['name' => 'Womenswear', 'slug' => 'womenswear', 'is_active' => true]);
        $product = Product::create([
            'designer_profile_id' => $profile->id,
            'category_id' => $category->id,
            'status' => ProductStatus::Published,
            'type' => ProductType::ReadyToWear,
            'name' => 'Adire Wrap Dress',
            'slug' => 'adire-wrap-dress',
            'description' => 'A contemporary wrap dress cut from hand-dyed adire cotton with a soft waist tie and considered finishing for versatile everyday styling.',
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

        return [$product, $variant];
    }
}
