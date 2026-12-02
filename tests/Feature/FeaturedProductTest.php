<?php

namespace Tests\Feature;

use App\Enums\ProductStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\MarketplaceDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class FeaturedProductTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(MarketplaceDemoSeeder::class);
    }

    public function test_staff_can_feature_and_unfeature_a_product(): void
    {
        $staff = User::factory()->create(['role' => UserRole::Staff]);
        $product = Product::query()->where('status', ProductStatus::Published)->first();

        Livewire::actingAs($staff)->test('pages::admin.products.index')->call('feature', $product->id, true);
        $this->assertNotNull($product->refresh()->featured_at);
        $this->get(route('home'))->assertSeeInOrder(['Featured pieces', $product->name]);

        Livewire::actingAs($staff)->test('pages::admin.products.index')->call('feature', $product->id, false);
        $this->assertNull($product->refresh()->featured_at);
        $this->get(route('home'))->assertDontSee('Featured pieces');
        $this->assertSame(['product.featured', 'product.unfeatured'], AuditLog::query()->where('auditable_id', $product->id)->pluck('event')->all());
    }

    public function test_the_featured_row_shows_only_on_the_unfiltered_shop(): void
    {
        Product::query()->first()->update(['featured_at' => now()]);

        $this->get(route('home'))->assertSee('Featured pieces');
        $this->get(route('home', ['q' => 'dress']))->assertDontSee('Featured pieces');
        $this->get(route('home', ['page' => 2]))->assertDontSee('Featured pieces');
    }

    public function test_taking_a_product_down_removes_it_from_the_featured_row(): void
    {
        $administrator = User::factory()->administrator()->create();
        $product = Product::query()->first();
        $product->update(['featured_at' => now()]);

        Livewire::actingAs($administrator)->test('pages::admin.products.index')->call('confirmTakedown', $product->id)->set('reason', 'Photos belong to another brand.')->call('takeDown');

        $this->assertNull($product->refresh()->featured_at);
        Livewire::actingAs($administrator)->test('pages::admin.products.index')->call('feature', $product->id, true)->assertHasErrors('featured');
    }

    public function test_customers_cannot_feature_products(): void
    {
        $this->actingAs(User::factory()->create())->get(route('admin.products.index'))->assertForbidden();
    }
}
