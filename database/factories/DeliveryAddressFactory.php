<?php

namespace Database\Factories;

use App\Enums\NigeriaState;
use App\Models\DeliveryAddress;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DeliveryAddress>
 */
class DeliveryAddressFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'label' => 'Home',
            'contact_name' => fake()->name(),
            'contact_phone' => '+2348012345678',
            'address_line_one' => fake()->unique()->streetAddress(),
            'address_line_two' => null,
            'city' => 'Ikeja',
            'state' => NigeriaState::Lagos,
            'delivery_instructions' => null,
            'is_default' => false,
        ];
    }
}
