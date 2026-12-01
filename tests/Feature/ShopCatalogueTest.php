<?php

namespace Tests\Feature;

use App\Actions\Designers\ReviewDesignerApplication;
use App\Actions\Designers\SubmitDesignerApplication;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Models\Category;
use App\Models\DesignerOrder;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShopCatalogueTest extends TestCase
{
    use RefreshDatabase;

    public function test_marketplace_catalogue_is_the_public_homepage(): void
    {
        $product = $this->publishedProduct();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Products from Nigerian designers')
            ->assertSee($product->name)
            ->assertSee($product->designerProfile->brand_name);
    }

    public function test_authenticated_customer_sees_the_marketplace_without_a_dashboard_link(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('My account')
            ->assertDontSee('Dashboard');
    }

    public function test_guests_can_browse_published_products(): void
    {
        $product = $this->publishedProduct();

        $this->get(route('shop'))
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee($product->designerProfile->brand_name);
    }

    public function test_drafts_and_products_from_hidden_storefronts_are_not_listed(): void
    {
        $published = $this->publishedProduct();
        $draft = $published->replicate(['slug', 'status', 'published_at']);
        $draft->fill(['name' => 'Private Draft', 'slug' => 'private-draft', 'status' => ProductStatus::Draft])->save();

        $this->get(route('shop'))
            ->assertSee($published->name)
            ->assertDontSee('Private Draft');

        $published->designerProfile->update(['is_published' => false, 'published_at' => null]);

        $this->get(route('shop'))->assertDontSee($published->name);
    }

    public function test_customers_can_search_and_filter_by_category_type_size_and_colour(): void
    {
        $product = $this->publishedProduct();

        $this->get(route('shop', [
            'q' => 'Adire',
            'category' => 'womenswear',
            'type' => ProductType::ReadyToWear->value,
            'size' => 'M',
            'color' => 'Indigo',
        ]))->assertOk()->assertSee($product->name);

        $this->get(route('shop', ['size' => '4XL']))->assertDontSee($product->name);
        $this->get(route('shop', ['color' => 'Yellow']))->assertDontSee($product->name);
    }

    public function test_in_stock_filter_hides_sold_out_ready_to_wear_products(): void
    {
        $product = $this->publishedProduct(stock: 0);

        $this->get(route('shop'))->assertSee($product->name);
        $this->get(route('shop', ['in_stock' => 1]))->assertDontSee($product->name);
    }

    public function test_price_filters_are_applied_in_naira(): void
    {
        $product = $this->publishedProduct();

        $this->get(route('shop', ['min_price' => 40000, 'max_price' => 50000]))->assertSee($product->name);
        $this->get(route('shop', ['max_price' => 30000]))->assertDontSee($product->name);
    }

    public function test_catalogue_displays_variant_price_range_verified_rating_sold_quantity_and_image_slider(): void
    {
        $product = $this->publishedProduct();
        $product->variants()->create([
            'sku' => 'AYO-DRESS-L-GOLD',
            'size' => 'L',
            'color_name' => 'Gold',
            'color_hex' => '#D4AF37',
            'price_minor' => 5500000,
            'stock_quantity' => 5,
            'low_stock_threshold' => 2,
            'is_active' => true,
        ]);
        $product->images()->create([
            'path' => 'products/test/dress-back.jpg',
            'alt_text' => 'Back of Adire dress',
            'sort_order' => 1,
            'is_primary' => false,
        ]);
        $customer = User::factory()->create();
        $order = Order::factory()->for($customer)->create(['payment_status' => PaymentStatus::Paid]);
        $designerOrder = DesignerOrder::factory()->for($order)->create();
        $orderItem = OrderItem::factory()->for($designerOrder)->create([
            'product_id' => $product->id,
            'quantity' => 3,
        ]);
        ProductReview::factory()->forPurchase($orderItem, $customer, $product)->create(['rating' => 4]);

        $this->get(route('shop'))
            ->assertOk()
            ->assertSee('₦45,000.00 – ₦55,000.00')
            ->assertSee('★ 4.0')
            ->assertSee('3 sold')
            ->assertSee('Next image');

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('₦45,000.00 – ₦55,000.00')
            ->assertSee('1 rating')
            ->assertSee('3 sold')
            ->assertSee('Product image gallery');
    }

    private function publishedProduct(int $stock = 8): Product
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
        $product->variants()->create([
            'sku' => 'AYO-DRESS-M-INDIGO',
            'size' => 'M',
            'color_name' => 'Indigo',
            'color_hex' => '#243b6b',
            'stock_quantity' => $stock,
            'low_stock_threshold' => 2,
            'is_active' => true,
        ]);

        return $product;
    }
}
