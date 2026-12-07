<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Enums\UserRole;
use App\Models\Cart;
use App\Models\DesignerProfile;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\MarketplaceDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class MarketplaceDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_complete_marketplace_demo_scenarios(): void
    {
        $this->seed(MarketplaceDemoSeeder::class);

        $designerProfiles = DesignerProfile::query()
            ->where('slug', 'like', 'demo-%')
            ->withCount('products')
            ->get();
        $products = Product::query()->where('slug', 'like', 'demo-%');
        $personalShopper = User::query()->where('email', 'you@fashionhub.test')->firstOrFail();
        $personalCart = Cart::query()->whereBelongsTo($personalShopper)->with('items')->firstOrFail();
        $administrator = User::query()->where('email', 'admin@fashionhub.test')->firstOrFail();

        $this->assertCount(5, $designerProfiles);
        $this->assertSame([10], $designerProfiles->pluck('products_count')->unique()->values()->all());
        $this->assertSame(50, $products->count());
        $this->assertSame(50, (clone $products)->where('status', ProductStatus::Published)->count());
        $this->assertSame(50, (clone $products)->has('images', '>=', 6)->count());
        $this->assertGreaterThan(0, (clone $products)->has('images', '>=', 8)->count());
        $this->assertSame(50, (clone $products)->has('variants', '>=', 6)->count());
        $this->assertSame(5, User::query()->where('role', UserRole::Designer)->count());
        $this->assertSame(3, User::query()->where('role', UserRole::Customer)->count());
        $this->assertSame(1, User::query()->where('role', UserRole::Administrator)->count());
        $this->assertSame(UserRole::Administrator, $administrator->role);
        $this->assertTrue(Hash::check(MarketplaceDemoSeeder::PASSWORD, $administrator->password));

        $this->assertCount(5, $personalCart->items);
        $this->assertSame(0, $personalShopper->orders()->count());
        $this->assertSame(1, Order::query()->where('status', OrderStatus::AwaitingPayment)->count());
        $this->assertSame(1, Order::query()->where('status', OrderStatus::Confirmed)->count());
        $this->assertSame(1, Order::query()->where('status', OrderStatus::Processing)->count());
        $this->assertSame(1, Order::query()->where('status', OrderStatus::Shipped)->count());
        $this->assertSame(1, Order::query()->where('status', OrderStatus::ReadyForPickup)->count());
        $this->assertSame(1, Order::query()->where('status', OrderStatus::Delivered)->count());
        $this->assertDatabaseCount('payment_transactions', 5);
        $this->assertDatabaseCount('order_fulfilments', 3);
        $this->assertDatabaseCount('designer_reviews', 1);
        Storage::disk('public')->assertExists('products/demo-seed/designer-01/product-01/image-01.jpg');
        Storage::disk('local')->assertExists('fulfilment-proofs/demo/dispatch-proof.jpg');

        foreach ($designerProfiles as $designerProfile) {
            Storage::disk('public')->assertExists([$designerProfile->logo_path, $designerProfile->cover_image_path]);
        }

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('50 products');
    }

    public function test_demo_data_refuses_to_load_on_the_live_site(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');

        $this->assertThrows(
            fn () => $this->artisan('db:seed', ['--force' => true])->run(),
            RuntimeException::class,
            'Demo data cannot be loaded on the live site',
        );
        $this->assertThrows(
            fn () => $this->artisan('db:seed', ['--class' => MarketplaceDemoSeeder::class, '--force' => true])->run(),
            RuntimeException::class,
        );

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('products', 0);
    }
}
