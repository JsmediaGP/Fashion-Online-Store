<?php

namespace Tests\Feature;

use App\Enums\ProductStatus;
use App\Models\DesignerProfile;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\MarketplaceDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class WishlistTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(MarketplaceDemoSeeder::class);
    }

    public function test_a_customer_can_save_and_remove_a_product(): void
    {
        $customer = User::factory()->create();
        $product = Product::query()->first();

        Livewire::actingAs($customer)->test('wishlist.toggle', ['productId' => $product->id])->call('toggle')->assertSet('saved', true)->assertDispatched('wishlist-updated');
        $this->actingAs($customer)->get(route('account.wishlist'))->assertOk()->assertSee($product->name);

        Livewire::actingAs($customer)->test('wishlist.toggle', ['productId' => $product->id])->assertSet('saved', true)->call('toggle')->assertSet('saved', false);
        $this->assertDatabaseEmpty('wishlist_items');
    }

    public function test_saving_twice_keeps_one_entry(): void
    {
        $customer = User::factory()->create();
        $product = Product::query()->first();

        Livewire::actingAs($customer)->test('wishlist.toggle', ['productId' => $product->id])->call('toggle');
        Livewire::actingAs($customer)->test('wishlist.toggle', ['productId' => $product->id])->set('saved', false)->call('toggle');

        $this->assertSame(1, $customer->wishlistItems()->count());
    }

    public function test_guests_and_team_accounts_are_sent_to_log_in(): void
    {
        $product = Product::query()->first();

        Livewire::test('wishlist.toggle', ['productId' => $product->id])->call('toggle')->assertRedirect(route('login'));
        Livewire::actingAs(User::factory()->administrator()->create())->test('wishlist.toggle', ['productId' => $product->id])->call('toggle')->assertRedirect(route('login'));
        $this->assertDatabaseEmpty('wishlist_items');
    }

    public function test_the_list_is_private_and_separates_unavailable_items(): void
    {
        $customer = User::factory()->create();
        [$available, $removed] = Product::query()->take(2)->get();
        $customer->wishlistItems()->createMany([['product_id' => $available->id], ['product_id' => $removed->id]]);
        $removed->update(['status' => ProductStatus::TakenDown]);

        $this->actingAs($customer)->get(route('account.wishlist'))->assertSeeInOrder([$available->name, 'No longer available', $removed->name]);
        $this->actingAs(User::factory()->create())->get(route('account.wishlist'))->assertSee('Nothing saved yet')->assertDontSee($available->name);
    }

    public function test_a_paused_designer_product_stays_in_the_list_with_its_label(): void
    {
        $customer = User::factory()->create();
        $product = Product::query()->first();
        $customer->wishlistItems()->create(['product_id' => $product->id]);
        DesignerProfile::query()->whereKey($product->designer_profile_id)->update(['is_accepting_orders' => false]);

        $this->actingAs($customer)->get(route('account.wishlist'))->assertSee($product->name)->assertSee('Not taking orders');
    }
}
