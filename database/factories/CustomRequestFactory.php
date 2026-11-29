<?php

namespace Database\Factories;

use App\Enums\CustomRequestStatus;
use App\Enums\FabricSource;
use App\Enums\FulfilmentMethod;
use App\Models\CustomRequest;
use App\Models\DesignerProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<CustomRequest>
 */
class CustomRequestFactory extends Factory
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
            'designer_profile_id' => fn (): int => DesignerProfile::query()->inRandomOrder()->firstOrFail()->id,
            'reference' => 'ASX-CUS-'.Str::upper(Str::random(10)),
            'status' => CustomRequestStatus::Submitted,
            'outfit_type' => fake()->randomElement(['Agbada', 'Evening dress', 'Two-piece set']),
            'description' => fake()->paragraph(),
            'occasion' => fake()->optional()->words(2, true),
            'desired_date' => fake()->dateTimeBetween('+3 weeks', '+3 months'),
            'color' => fake()->safeColorName(),
            'fabric_source' => FabricSource::Designer,
            'quantity' => 1,
            'budget_min_minor' => 5000000,
            'budget_max_minor' => 15000000,
            'fulfilment_method' => FulfilmentMethod::Pickup,
            'contact_name' => fake()->name(),
            'contact_email' => fake()->safeEmail(),
            'contact_phone' => fake()->phoneNumber(),
            'measurement_snapshot' => ['unit' => 'inches', 'measurements' => ['chest' => 38, 'waist' => 32]],
            'submitted_at' => now(),
        ];
    }
}
