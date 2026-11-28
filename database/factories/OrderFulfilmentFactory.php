<?php

namespace Database\Factories;

use App\Models\DesignerOrder;
use App\Models\OrderFulfilment;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<OrderFulfilment>
 */
class OrderFulfilmentFactory extends Factory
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
            'provider_name' => 'GIG Logistics',
            'service_name' => 'Standard delivery',
            'tracking_reference' => fake()->bothify('GIG-########'),
            'waybill_number' => fake()->bothify('WB-########'),
            'proof_path' => null,
            'proof_original_name' => null,
            'proof_mime' => null,
            'confirmation_code' => '123456',
            'confirmation_code_hash' => Hash::make('123456'),
            'confirmation_attempts' => 0,
            'confirmed_by_user_id' => null,
            'confirmation_method' => null,
            'expected_delivery_at' => now()->addDays(3)->toDateString(),
            'dispatched_at' => now(),
            'ready_for_pickup_at' => null,
            'confirmed_at' => null,
        ];
    }
}
