<?php

namespace Tests\Feature;

use App\Actions\Designers\ReviewDesignerApplication;
use App\Actions\Designers\SubmitDesignerApplication;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PayoutAccountStatus;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Models\Category;
use App\Models\CustomRequest;
use App\Models\DesignerOrder;
use App\Models\DesignerProfile;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DesignerBankDetailsRequirementTest extends TestCase
{
    use RefreshDatabase;

    public function test_storefront_cannot_be_published_without_bank_details(): void
    {
        $profile = $this->designer(published: false);
        $profile->update(['logo_path' => 'logo.jpg', 'cover_image_path' => 'cover.jpg', 'delivery_available' => true, 'offers_ready_to_wear' => true, 'turnaround_min_days' => 1, 'turnaround_max_days' => 3]);
        $this->assertTrue($profile->isComplete());

        Livewire::actingAs($profile->user)->test('pages::designer.business-profile')->call('togglePublished')->assertHasErrors('publish');
        $this->assertFalse($profile->refresh()->is_published);

        $this->withPayoutDetails($profile);
        Livewire::actingAs($profile->user->refresh())->test('pages::designer.business-profile')->call('togglePublished')->assertHasNoErrors();
        $this->assertTrue($profile->refresh()->is_published);
    }

    public function test_products_and_storefront_stay_hidden_until_bank_details_are_added(): void
    {
        $profile = $this->designer();
        $variant = $this->variant($profile);
        $urls = [route('products.show', $variant->product), route('designers.show', $profile)];
        foreach ($urls as $url) {
            $this->get($url)->assertNotFound();
        }
        $this->get(route('shop'))->assertOk()->assertDontSee($variant->product->name);
        $this->assertFalse($variant->isAvailableForSale());

        $this->withPayoutDetails($profile);

        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }
        $this->get(route('shop'))->assertOk()->assertSee($variant->product->name);
        $this->assertTrue($variant->fresh()->isAvailableForSale());
    }

    public function test_rejected_bank_details_stop_new_sales(): void
    {
        $profile = $this->withPayoutDetails($this->designer());
        $variant = $this->variant($profile);
        $this->assertTrue($variant->isAvailableForSale());

        $profile->payoutAccount->update(['status' => PayoutAccountStatus::Rejected]);

        $this->assertFalse($variant->fresh()->isAvailableForSale());
    }

    public function test_orders_cannot_be_started_without_bank_details(): void
    {
        $profile = $this->designer();
        $order = Order::factory()->create(['status' => OrderStatus::Confirmed, 'payment_status' => PaymentStatus::Paid]);
        $designerOrder = DesignerOrder::factory()->for($order)->for($profile, 'designerProfile')->create(['status' => OrderStatus::Confirmed]);
        $url = route('designer.orders.status.update', $designerOrder->reference);

        $this->actingAs($profile->user)->patch($url, ['status' => 'processing'])->assertSessionHasErrors(['status' => 'Add your bank details under Earnings before you continue.']);
        $this->assertSame(OrderStatus::Confirmed, $designerOrder->refresh()->status);

        $this->withPayoutDetails($profile);
        $this->actingAs($profile->user->refresh())->patch($url, ['status' => 'processing'])->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::Processing, $designerOrder->refresh()->status);
    }

    public function test_custom_quotes_cannot_be_sent_without_bank_details(): void
    {
        $profile = $this->designer();
        $customRequest = CustomRequest::factory()->create(['designer_profile_id' => $profile->id]);

        $this->actingAs($profile->user)->post(route('designer.custom-requests.quotes.store', $customRequest), [
            'line_items' => [['description' => 'Tailoring', 'amount' => 50000]], 'production_days' => 7, 'expires_at' => now()->addDays(3)->toDateString(),
        ])->assertSessionHasErrors('quote');

        $this->assertDatabaseCount('custom_quotes', 0);
    }

    public function test_studio_tells_the_designer_to_add_bank_details(): void
    {
        $profile = $this->designer();

        $this->actingAs($profile->user)->get(route('designer.studio'))->assertOk()->assertSee('You cannot publish, sell or start orders until you do.');

        $this->withPayoutDetails($profile);
        $this->actingAs($profile->user->refresh())->get(route('designer.studio'))->assertOk()->assertDontSee('You cannot publish, sell or start orders until you do.');
    }

    private function variant(DesignerProfile $profile): ProductVariant
    {
        $category = Category::create(['name' => 'Womenswear', 'slug' => 'womenswear', 'is_active' => true]);
        $product = Product::create(['designer_profile_id' => $profile->id, 'category_id' => $category->id, 'status' => ProductStatus::Published, 'type' => ProductType::ReadyToWear, 'name' => 'Adire Wrap Dress', 'slug' => 'adire-wrap-dress', 'description' => 'A contemporary wrap dress cut from hand-dyed adire cotton.', 'price_minor' => 4500000, 'currency' => 'NGN', 'published_at' => now()]);

        return $product->variants()->create(['sku' => 'AYO-M', 'size' => 'M', 'color_name' => 'Indigo', 'stock_quantity' => 5, 'low_stock_threshold' => 1, 'is_active' => true]);
    }

    private function designer(bool $published = true): DesignerProfile
    {
        $application = app(SubmitDesignerApplication::class)->handle(User::factory()->create(), [
            'brand_name' => 'Ayo Stitches', 'business_phone' => '+2348012345678', 'city' => 'Ikeja', 'state' => 'Lagos',
            'years_experience' => 5, 'categories' => ['Ready-to-wear'], 'bio' => 'A Nigerian fashion studio creating contemporary occasion pieces.',
        ]);
        $profile = app(ReviewDesignerApplication::class)->approve($application, User::factory()->administrator()->create());
        $profile->update(['is_published' => $published, 'published_at' => $published ? now() : null, 'logo_path' => 'logo.jpg']);

        return $profile->refresh();
    }
}
