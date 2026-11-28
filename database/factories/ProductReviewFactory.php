<?php

namespace Database\Factories;

use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductReview>
 */
class ProductReviewFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => function (): int {
                $productId = Product::query()->inRandomOrder()->value('id');

                if (! is_int($productId)) {
                    throw new \LogicException('A product review requires an existing product.');
                }

                return $productId;
            },
            'order_item_id' => OrderItem::factory(),
            'user_id' => User::factory(),
            'rating' => fake()->numberBetween(3, 5),
            'comment' => fake()->sentence(),
            'published_at' => now(),
        ];
    }

    public function forPurchase(OrderItem $orderItem, User $customer, Product $product): static
    {
        return $this->state(fn (): array => [
            'product_id' => $product->id,
            'order_item_id' => $orderItem->id,
            'user_id' => $customer->id,
        ]);
    }
}
