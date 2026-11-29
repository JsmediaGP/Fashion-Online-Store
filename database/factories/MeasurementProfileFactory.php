<?php

namespace Database\Factories;

use App\Models\MeasurementProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MeasurementProfile>
 */
class MeasurementProfileFactory extends Factory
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
            'name' => fake()->randomElement(['Everyday fit', 'Formal fit', 'Traditional wear']),
            'unit' => 'inches',
            'measurements' => ['chest' => fake()->randomFloat(1, 30, 50), 'waist' => fake()->randomFloat(1, 24, 45), 'hips' => fake()->randomFloat(1, 30, 55)],
            'notes' => fake()->optional()->sentence(),
            'is_default' => false,
        ];
    }
}
