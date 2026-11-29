<?php

namespace Database\Factories;

use App\Enums\CancellationEligibility;
use App\Enums\CancellationRequester;
use App\Enums\CancellationRequestStatus;
use App\Models\DesignerOrder;
use App\Models\OrderCancellationRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderCancellationRequest>
 */
class OrderCancellationRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => fn (): int => DesignerOrder::factory()->create()->order_id,
            'designer_order_id' => fn (array $attributes): int => DesignerOrder::query()
                ->where('order_id', $attributes['order_id'])
                ->value('id') ?? throw new \RuntimeException('A designer order is required for this cancellation request.'),
            'requested_by_user_id' => User::factory(),
            'requester' => CancellationRequester::Customer,
            'status' => CancellationRequestStatus::PendingReview,
            'eligibility' => CancellationEligibility::ManualReview,
            'reason' => fake()->paragraph(),
        ];
    }
}
