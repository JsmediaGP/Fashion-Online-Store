<?php

namespace Tests\Feature;

use App\Enums\ProductStatus;
use App\Enums\UserRole;
use App\Models\DesignerProfile;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\MarketplaceDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarketplaceDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_repeatable_marketplace_demo_data(): void
    {
        $this->seed(MarketplaceDemoSeeder::class);
        $this->seed(MarketplaceDemoSeeder::class);

        $designerProfiles = DesignerProfile::query()
            ->where('slug', 'like', 'demo-%')
            ->withCount('products')
            ->get();
        $products = Product::query()->where('slug', 'like', 'demo-%');
        $multiVariantProduct = Product::query()
            ->where('slug', 'like', 'demo-%')
            ->has('variants', '>=', 6)
            ->with('variants')
            ->firstOrFail();

        $this->assertCount(10, $designerProfiles);
        $this->assertSame([50], $designerProfiles->pluck('products_count')->unique()->values()->all());
        $this->assertSame(500, $products->count());
        $this->assertSame(500, (clone $products)->where('status', ProductStatus::Published)->count());
        $this->assertSame(300, (clone $products)->has('variants', '>=', 6)->count());
        $this->assertGreaterThan(1, $multiVariantProduct->variants->map->effectivePriceMinor()->unique()->count());
        $this->assertSame(10, User::query()->where('role', UserRole::Designer)->where('email', 'like', 'designer%@fashionhub.test')->count());
        $this->assertSame(3, User::query()->where('role', UserRole::Customer)->where('email', 'like', 'shopper%@fashionhub.test')->count());

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('500 products');
    }
}
