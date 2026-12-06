<?php

namespace Tests\Feature;

use App\Actions\Designers\ReviewDesignerApplication;
use App\Actions\Designers\SubmitDesignerApplication;
use App\Enums\CustomRequestStatus;
use App\Enums\FulfilmentMethod;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Exceptions\CartException;
use App\Models\Category;
use App\Models\CustomRequest;
use App\Models\DesignerProfile;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class DesignerAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_designer_can_save_their_availability(): void
    {
        $profile = $this->designerProfile();

        Livewire::actingAs($profile->user)->test('pages::designer.availability')
            ->set('is_accepting_orders', false)
            ->set('custom_order_limit', '4')
            ->set('away_from', today()->addDay()->toDateString())
            ->set('away_until', today()->addDays(5)->toDateString())
            ->set('availability_note', 'Back soon')
            ->call('save')
            ->assertHasNoErrors();

        $profile->refresh();
        $this->assertFalse($profile->is_accepting_orders);
        $this->assertSame(4, $profile->custom_order_limit);
        $this->assertSame('Back soon', $profile->availability_note);
        $this->assertFalse($profile->isAway());
    }

    public function test_a_designer_can_clear_their_limit_and_days_off(): void
    {
        $profile = $this->designerProfile(['custom_order_limit' => 2, 'away_from' => today(), 'away_until' => today()]);

        Livewire::actingAs($profile->user)->test('pages::designer.availability')
            ->call('clearDaysOff')
            ->set('custom_order_limit', '')
            ->call('save')
            ->assertHasNoErrors();

        $profile->refresh();
        $this->assertNull($profile->custom_order_limit);
        $this->assertNull($profile->away_from);
        $this->assertNull($profile->away_until);
    }

    #[TestWith(['2030-01-10', '2030-01-01'])]
    #[TestWith([null, '2030-01-10'])]
    #[TestWith(['2030-01-10', null])]
    #[TestWith(['2020-01-01', '2020-01-02'])]
    public function test_days_off_must_make_sense(?string $from, ?string $until): void
    {
        $profile = $this->designerProfile();

        $page = Livewire::actingAs($profile->user)->test('pages::designer.availability')->set('away_from', $from)->set('away_until', $until)->call('save');

        $this->assertTrue($page->errors()->hasAny(['away_from', 'away_until']));
        $this->assertNull($profile->refresh()->away_until);
    }

    public function test_only_designers_can_open_the_page(): void
    {
        $this->actingAs(User::factory()->create())->get(route('designer.availability'))->assertForbidden();
        $this->actingAs($this->designerProfile()->user)->get(route('designer.availability'))->assertOk();
    }

    public function test_a_paused_designer_stays_visible_but_cannot_be_bought_from(): void
    {
        $profile = $this->designerProfile(['is_accepting_orders' => false]);
        $variant = $this->variant($profile);

        $this->get(route('home'))->assertSee($variant->product->name)->assertSee('Not taking orders');
        $this->get(route('products.show', $variant->product))->assertOk()->assertSee('is not taking new orders right now')->assertDontSee('Sign in to add to cart');
        $this->get(route('home', ['in_stock' => 1]))->assertDontSee($variant->product->name);

        $this->expectException(CartException::class);
        $this->expectExceptionMessage('is not taking new orders right now');
        app(CartService::class)->add(User::factory()->create(), $variant, 1);
    }

    public function test_pausing_stops_a_cart_that_was_filled_earlier(): void
    {
        $profile = $this->designerProfile();
        $customer = User::factory()->create();
        app(CartService::class)->add($customer, $this->variant($profile), 1);
        $profile->update(['is_accepting_orders' => false]);

        $this->actingAs($customer)->post(route('checkout.store'), [
            'contact_name' => 'Ada', 'contact_email' => 'ada@example.com', 'contact_phone' => '+2348011112222',
            'fulfilment_methods' => [$profile->id => FulfilmentMethod::Pickup->value], 'accept_terms' => '1',
        ])->assertSessionHasErrors('cart');

        $this->assertDatabaseEmpty('orders');
    }

    public function test_days_off_close_custom_requests_but_not_the_shop(): void
    {
        $profile = $this->designerProfile(['away_from' => today(), 'away_until' => today()->addDays(2)]);
        $variant = $this->variant($profile);

        $this->assertStringContainsString('is away until', (string) $profile->customRequestBlocker());
        $this->assertTrue($variant->canAddToCart());

        $this->travel(3)->days();
        $this->assertNull($profile->customRequestBlocker());
    }

    public function test_the_limit_counts_only_paid_unfinished_work(): void
    {
        $profile = $this->designerProfile(['custom_order_limit' => 2]);
        foreach ([CustomRequestStatus::InProduction, CustomRequestStatus::Submitted, CustomRequestStatus::AwaitingPayment, CustomRequestStatus::Ready, CustomRequestStatus::Completed] as $status) {
            CustomRequest::factory()->for($profile, 'designerProfile')->create(['status' => $status]);
        }
        $this->assertNull($profile->customRequestBlocker());

        CustomRequest::factory()->for($profile, 'designerProfile')->create(['status' => CustomRequestStatus::Confirmed]);

        $this->assertStringContainsString('fully booked', (string) $profile->customRequestBlocker());
    }

    public function test_a_closed_designer_cannot_receive_a_custom_request(): void
    {
        $profile = $this->designerProfile(['is_accepting_orders' => false]);
        $this->actingAs(User::factory()->create());

        $this->get(route('account.custom-requests.create', $profile))->assertRedirect(route('designers.show', $profile))->assertSessionHas('status');
        $this->get(route('designers.show', $profile))->assertOk()->assertDontSee('Request a custom piece');
        $this->post(route('account.custom-requests.store'), [
            'designer_profile_id' => $profile->id, 'outfit_type' => 'Agbada', 'description' => 'A three-piece agbada.', 'fabric_source' => 'designer',
            'quantity' => 1, 'fulfilment_method' => 'pickup', 'contact_name' => 'Ada', 'contact_email' => 'ada@example.com', 'contact_phone' => '+2348011112222',
            'measurement_unit' => 'inches', 'measurements' => ['chest' => 38],
        ])->assertSessionHasErrors('designer_profile_id');

        $this->assertDatabaseEmpty('custom_requests');
    }

    private function variant(DesignerProfile $profile): ProductVariant
    {
        $category = Category::query()->create(['name' => 'Dresses', 'slug' => 'dresses', 'is_active' => true]);
        $product = Product::query()->create([
            'designer_profile_id' => $profile->id,
            'category_id' => $category->id,
            'name' => 'Lagos Evening Dress',
            'slug' => 'lagos-evening-dress',
            'type' => ProductType::ReadyToWear,
            'description' => 'A carefully finished evening dress for memorable Nigerian occasions.',
            'price_minor' => 4500000,
            'status' => ProductStatus::Published,
            'published_at' => now(),
        ]);

        return $product->variants()->create([
            'sku' => 'LED-M-GRN', 'size' => 'M', 'color_name' => 'Green', 'color_hex' => '#176B55',
            'stock_quantity' => 5, 'low_stock_threshold' => 1, 'is_active' => true,
        ]);
    }

    /** @param array<string, mixed> $attributes */
    private function designerProfile(array $attributes = []): DesignerProfile
    {
        $application = app(SubmitDesignerApplication::class)->handle(User::factory()->create(), [
            'brand_name' => 'Ayo Bespoke',
            'business_phone' => '+2348012345678',
            'city' => 'Ikeja',
            'state' => 'Lagos',
            'years_experience' => 6,
            'categories' => ['Custom orders'],
            'bio' => 'A Nigerian bespoke studio producing carefully fitted occasion wear for modern customers.',
            'portfolio_url' => null,
            'instagram_handle' => null,
        ]);
        $profile = $this->withPayoutDetails(app(ReviewDesignerApplication::class)->approve($application, User::factory()->administrator()->create()));
        $profile->update(['is_published' => true, 'offers_custom_orders' => true, 'pickup_available' => true, 'delivery_available' => true, ...$attributes]);

        return $profile->refresh();
    }
}
