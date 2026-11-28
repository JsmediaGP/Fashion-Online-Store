<?php

namespace Database\Factories;

use App\Models\DesignerOrder;
use App\Models\DesignerProfile;
use App\Models\DesignerReview;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DesignerReview>
 */
class DesignerReviewFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'designer_order_id' => DesignerOrder::factory(),
            'designer_profile_id' => function (array $attributes): int {
                $profileId = DesignerOrder::query()
                    ->whereKey($attributes['designer_order_id'])
                    ->value('designer_profile_id');

                if (! is_int($profileId)) {
                    throw new \LogicException('A designer review requires an order assigned to a designer profile.');
                }

                return $profileId;
            },
            'user_id' => User::factory(),
            'rating' => fake()->numberBetween(3, 5),
            'comment' => fake()->sentence(),
            'published_at' => now(),
        ];
    }

    public function forPurchase(DesignerOrder $designerOrder, User $customer, DesignerProfile $profile): static
    {
        return $this->state(fn (): array => [
            'designer_order_id' => $designerOrder->id,
            'designer_profile_id' => $profile->id,
            'user_id' => $customer->id,
        ]);
    }
}
