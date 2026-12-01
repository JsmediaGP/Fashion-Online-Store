<?php

namespace Tests\Feature;

use App\Actions\Designers\ReviewDesignerApplication;
use App\Actions\Designers\SubmitDesignerApplication;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Models\Category;
use App\Models\DesignerOrder;
use App\Models\DesignerProfile;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductReviewWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_publish_one_verified_product_rating_after_delivery(): void
    {
        [$customer, $order, , $orderItem] = $this->deliveredPurchase();

        $this->actingAs($customer)
            ->post(route('account.orders.product-reviews.store', [$order->order_number, $orderItem->id]), [
                'product_rating' => 5,
                'comment' => 'The finishing and fit are excellent.',
            ])
            ->assertRedirect(route('account.orders.show', $order->order_number))
            ->assertSessionHas('status', 'Thank you. Your verified product rating is now published.');

        $this->assertDatabaseHas('product_reviews', [
            'order_item_id' => $orderItem->id,
            'product_id' => $orderItem->product_id,
            'user_id' => $customer->id,
            'rating' => 5,
            'comment' => 'The finishing and fit are excellent.',
        ]);
    }

    public function test_customer_cannot_rate_a_product_before_delivery(): void
    {
        [$customer, $order, $designerOrder, $orderItem] = $this->deliveredPurchase();
        $designerOrder->update(['status' => OrderStatus::Processing, 'delivered_at' => null]);

        $this->actingAs($customer)
            ->from(route('account.orders.show', $order->order_number))
            ->post(route('account.orders.product-reviews.store', [$order->order_number, $orderItem->id]), [
                'product_rating' => 4,
            ])
            ->assertRedirect(route('account.orders.show', $order->order_number))
            ->assertSessionHasErrors([
                'product_rating_'.$orderItem->id => 'You can rate this product after delivery is confirmed.',
            ]);

        $this->assertDatabaseCount('product_reviews', 0);
    }

    public function test_customer_cannot_rate_another_customers_product_or_rate_twice(): void
    {
        [$customer, $order, , $orderItem] = $this->deliveredPurchase();

        $this->actingAs(User::factory()->create())
            ->post(route('account.orders.product-reviews.store', [$order->order_number, $orderItem->id]), [
                'product_rating' => 5,
            ])
            ->assertNotFound();

        $this->actingAs($customer)
            ->post(route('account.orders.product-reviews.store', [$order->order_number, $orderItem->id]), [
                'product_rating' => 5,
            ]);

        $this->actingAs($customer)
            ->from(route('account.orders.show', $order->order_number))
            ->post(route('account.orders.product-reviews.store', [$order->order_number, $orderItem->id]), [
                'product_rating' => 4,
            ])
            ->assertRedirect(route('account.orders.show', $order->order_number))
            ->assertSessionHasErrors([
                'product_rating_'.$orderItem->id => 'You have already rated this product for this order.',
            ]);

        $this->assertDatabaseCount('product_reviews', 1);
    }

    /** @return array{User, Order, DesignerOrder, OrderItem} */
    private function deliveredPurchase(): array
    {
        $customer = User::factory()->create();
        $profile = $this->designerProfile();
        $category = Category::create(['name' => 'Womenswear', 'slug' => 'womenswear', 'is_active' => true]);
        $product = Product::create([
            'designer_profile_id' => $profile->id,
            'category_id' => $category->id,
            'status' => ProductStatus::Published,
            'type' => ProductType::ReadyToWear,
            'name' => 'Adire Wrap Dress',
            'slug' => 'adire-wrap-dress',
            'description' => 'A contemporary wrap dress cut from hand-dyed adire cotton.',
            'price_minor' => 4500000,
            'currency' => 'NGN',
            'published_at' => now(),
        ]);
        $order = Order::factory()->for($customer)->create([
            'status' => OrderStatus::Delivered,
            'payment_status' => PaymentStatus::Paid,
        ]);
        $designerOrder = DesignerOrder::factory()
            ->for($order)
            ->for($profile, 'designerProfile')
            ->create(['status' => OrderStatus::Delivered, 'delivered_at' => now()]);
        $orderItem = OrderItem::factory()->for($designerOrder)->create(['product_id' => $product->id]);

        return [$customer, $order, $designerOrder, $orderItem];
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
