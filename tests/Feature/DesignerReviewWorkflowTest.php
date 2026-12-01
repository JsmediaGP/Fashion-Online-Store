<?php

namespace Tests\Feature;

use App\Actions\Designers\ReviewDesignerApplication;
use App\Actions\Designers\SubmitDesignerApplication;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\DesignerOrder;
use App\Models\DesignerProfile;
use App\Models\Order;
use App\Models\User;
use App\Notifications\DesignerReviewReceived;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class DesignerReviewWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_publish_one_verified_rating_after_delivery(): void
    {
        Notification::fake();
        [$customer, $profile, $order, $designerOrder] = $this->deliveredOrder();

        $this->actingAs($customer)
            ->post(route('account.orders.reviews.store', [
                $order->order_number,
                $designerOrder->reference,
            ]), [
                'rating' => 5,
                'comment' => 'Beautiful finishing and exactly as pictured.',
            ])
            ->assertRedirect(route('account.orders.show', $order->order_number))
            ->assertSessionHas('status', 'Thank you. Your verified rating is now published.');

        $this->assertDatabaseHas('designer_reviews', [
            'designer_order_id' => $designerOrder->id,
            'designer_profile_id' => $profile->id,
            'user_id' => $customer->id,
            'rating' => 5,
            'comment' => 'Beautiful finishing and exactly as pictured.',
        ]);
        Notification::assertSentTo($profile->user, DesignerReviewReceived::class);
    }

    public function test_customer_cannot_rate_before_delivery_is_confirmed(): void
    {
        [$customer, , $order, $designerOrder] = $this->deliveredOrder();
        $order->update(['status' => OrderStatus::Shipped]);
        $designerOrder->update(['status' => OrderStatus::Shipped, 'delivered_at' => null]);

        $this->actingAs($customer)
            ->from(route('account.orders.show', $order->order_number))
            ->post(route('account.orders.reviews.store', [
                $order->order_number,
                $designerOrder->reference,
            ]), ['rating' => 4])
            ->assertRedirect(route('account.orders.show', $order->order_number))
            ->assertSessionHasErrors(['rating' => 'You can rate this designer after delivery is confirmed.']);

        $this->assertDatabaseCount('designer_reviews', 0);
    }

    public function test_customer_cannot_rate_another_customers_order(): void
    {
        [, , $order, $designerOrder] = $this->deliveredOrder();

        $this->actingAs(User::factory()->create())
            ->post(route('account.orders.reviews.store', [
                $order->order_number,
                $designerOrder->reference,
            ]), ['rating' => 5])
            ->assertNotFound();

        $this->assertDatabaseCount('designer_reviews', 0);
    }

    public function test_verified_rating_appears_on_designer_storefront_and_is_escaped(): void
    {
        [$customer, $profile, , $designerOrder] = $this->deliveredOrder();
        $designerOrder->review()->create([
            'designer_profile_id' => $profile->id,
            'user_id' => $customer->id,
            'rating' => 4,
            'comment' => '<script>alert("review")</script> Excellent outfit.',
            'published_at' => now(),
        ]);
        $profile->update(['is_published' => true, 'published_at' => now()]);

        $this->get(route('designers.show', $profile))
            ->assertOk()
            ->assertSee('★ 4.0')
            ->assertSee('Verified purchase')
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee('<script>alert("review")</script>', false);
    }

    /** @return array{User, DesignerProfile, Order, DesignerOrder} */
    private function deliveredOrder(): array
    {
        $customer = User::factory()->create();
        $profile = $this->designerProfile();
        $order = Order::factory()->for($customer)->create([
            'status' => OrderStatus::Delivered,
            'payment_status' => PaymentStatus::Paid,
        ]);
        $designerOrder = DesignerOrder::factory()
            ->for($order)
            ->for($profile, 'designerProfile')
            ->create([
                'status' => OrderStatus::Delivered,
                'delivered_at' => now(),
            ]);

        return [$customer, $profile, $order, $designerOrder];
    }

    private function designerProfile(): DesignerProfile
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

        return $this->withPayoutDetails(app(ReviewDesignerApplication::class)->approve($application, $administrator));
    }
}
