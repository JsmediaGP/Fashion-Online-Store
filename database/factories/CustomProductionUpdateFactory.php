<?php

namespace Database\Factories;

use App\Enums\ProductionStage;
use App\Models\CustomProductionUpdate;
use App\Models\CustomRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CustomProductionUpdate>
 */
class CustomProductionUpdateFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'custom_request_id' => CustomRequest::factory(),
            'user_id' => User::factory(),
            'stage' => ProductionStage::Sewing,
            'message' => fake()->sentence(),
            'customer_action_required' => false,
        ];
    }
}
