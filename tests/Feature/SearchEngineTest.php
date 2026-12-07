<?php

namespace Tests\Feature;

use App\Actions\Designers\ReviewDesignerApplication;
use App\Actions\Designers\SubmitDesignerApplication;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class SearchEngineTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_page_gives_search_engines_and_link_previews_its_details(): void
    {
        $product = $this->publishedProduct();

        $response = $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('<meta name="robots" content="index, follow, max-image-preview:large" />', false)
            ->assertSee('<link rel="canonical" href="'.route('products.show', $product).'" />', false)
            ->assertSee('<meta property="og:title" content="Adire Wrap Dress by Ayo Stitches - '.config('app.name').'" />', false)
            ->assertSee('<meta property="og:type" content="product" />', false)
            ->assertSee('<meta property="og:image" content="'.asset('storage/products/test/dress.jpg').'" />', false)
            ->assertSee('<meta name="description" content="₦45,000.00. A contemporary wrap dress', false);

        $productData = collect($this->structuredData($response))->firstWhere('@type', 'Product');

        $this->assertSame('Adire Wrap Dress', $productData['name']);
        $this->assertSame(['@type' => 'Brand', 'name' => 'Ayo Stitches'], $productData['brand']);
        $this->assertSame('Offer', $productData['offers']['@type']);
        $this->assertSame('45000.00', $productData['offers']['price']);
        $this->assertSame('NGN', $productData['offers']['priceCurrency']);
        $this->assertSame('https://schema.org/InStock', $productData['offers']['availability']);
        $this->assertArrayNotHasKey('aggregateRating', $productData);
    }

    public function test_product_data_shows_price_ranges_and_sold_out_or_made_to_order_availability(): void
    {
        $product = $this->publishedProduct(stock: 0);
        $product->variants()->create([
            'sku' => 'AYO-DRESS-L-INDIGO', 'size' => 'L', 'color_name' => 'Indigo', 'price_minor' => 5200000,
            'stock_quantity' => 0, 'low_stock_threshold' => 2, 'is_active' => true,
        ]);

        $offer = collect($this->structuredData($this->get(route('products.show', $product))))->firstWhere('@type', 'Product')['offers'];

        $this->assertSame('AggregateOffer', $offer['@type']);
        $this->assertSame(['45000.00', '52000.00'], [$offer['lowPrice'], $offer['highPrice']]);
        $this->assertSame('https://schema.org/OutOfStock', $offer['availability']);

        $product->update(['type' => ProductType::MadeToOrder]);

        $offer = collect($this->structuredData($this->get(route('products.show', $product))))->firstWhere('@type', 'Product')['offers'];

        $this->assertSame('https://schema.org/MadeToOrder', $offer['availability']);
    }

    public function test_structured_data_cannot_break_out_of_its_script_tag(): void
    {
        $product = $this->publishedProduct();
        $product->update(['name' => 'Dress</script><script>alert(1)</script>']);

        $response = $this->get(route('products.show', $product))->assertOk();

        $response->assertDontSee('</script><script>alert(1)', false);
        $this->assertSame('Dress</script><script>alert(1)</script>', collect($this->structuredData($response))->firstWhere('@type', 'Product')['name']);
    }

    public function test_designer_storefront_is_described_as_an_organisation(): void
    {
        $profile = $this->publishedProduct()->designerProfile;

        $response = $this->get(route('designers.show', $profile))
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.route('designers.show', $profile).'" />', false)
            ->assertSee('<meta property="og:title" content="Ayo Stitches - Nigerian fashion designer in Ikeja - '.config('app.name').'" />', false);

        $organisation = collect($this->structuredData($response))->firstWhere('@type', 'Organization');

        $this->assertSame('Ayo Stitches', $organisation['name']);
        $this->assertSame(['https://www.instagram.com/ayostitches'], $organisation['sameAs']);
        $this->assertSame('NG', $organisation['address']['addressCountry']);
    }

    public function test_category_pages_are_indexed_but_searches_and_filters_are_not(): void
    {
        $this->publishedProduct();

        $this->get(route('home'))
            ->assertSee('<link rel="canonical" href="'.route('home').'" />', false)
            ->assertSee('"@type":"Organization"', false);

        $this->get(route('shop', ['category' => 'womenswear', 'sort' => 'price_low']))
            ->assertSee('<meta property="og:title" content="Womenswear from Nigerian designers - '.config('app.name').'" />', false)
            ->assertSee('<meta name="robots" content="index, follow, max-image-preview:large" />', false)
            ->assertSee('<link rel="canonical" href="'.route('shop', ['category' => 'womenswear']).'" />', false);

        foreach ([['q' => 'Adire'], ['size' => 'M'], ['category' => 'not-a-category']] as $query) {
            $this->get(route('shop', $query))
                ->assertSee('<meta name="robots" content="noindex, follow" />', false)
                ->assertDontSee('rel="canonical"', false);
        }
    }

    public function test_private_pages_ask_search_engines_not_to_index_them(): void
    {
        $this->get(route('login'))->assertSee('<meta name="robots" content="noindex, follow" />', false);

        $this->actingAs(User::factory()->create())
            ->get(route('account.overview'))
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, follow" />', false)
            ->assertDontSee('rel="canonical"', false);
    }

    public function test_sitemap_lists_only_public_products_designers_and_categories(): void
    {
        $product = $this->publishedProduct();
        $draft = $product->replicate(['slug', 'status', 'published_at']);
        $draft->fill(['name' => 'Private Draft', 'slug' => 'private-draft', 'status' => ProductStatus::Draft])->save();
        Category::create(['name' => 'Empty', 'slug' => 'empty', 'is_active' => true]);

        $this->get(route('sitemap'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('<loc>'.route('home').'</loc>', false)
            ->assertSee('<loc>'.route('policies.returns').'</loc>', false)
            ->assertSee('<loc>'.route('products.show', $product).'</loc>', false)
            ->assertSee('<loc>'.route('designers.show', $product->designerProfile).'</loc>', false)
            ->assertSee('<loc>'.e(route('shop', ['category' => 'womenswear'])).'</loc>', false)
            ->assertDontSee('private-draft')
            ->assertDontSee('category=empty');

        $product->designerProfile->update(['is_published' => false, 'published_at' => null]);

        $this->get(route('sitemap'))
            ->assertDontSee(route('products.show', $product))
            ->assertDontSee(route('designers.show', $product->designerProfile));
    }

    public function test_robots_file_blocks_test_copies_and_points_the_live_site_to_its_sitemap(): void
    {
        $this->get(route('robots'))
            ->assertOk()
            ->assertSeeText("User-agent: *\nDisallow: /\n", false);

        $this->app->detectEnvironment(fn (): string => 'production');

        $this->get(route('robots'))
            ->assertOk()
            ->assertSee('Disallow: /account')
            ->assertSee('Disallow: /checkout')
            ->assertSee('Disallow: /designer/')
            ->assertDontSee("Disallow: /\n", false)
            ->assertSee('Sitemap: '.route('sitemap'));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function structuredData(TestResponse $response): array
    {
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $response->getContent(), $matches);

        return array_map(fn (string $json): array => json_decode($json, true, flags: JSON_THROW_ON_ERROR), $matches[1]);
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
