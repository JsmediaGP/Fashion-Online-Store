<?php

namespace Database\Factories;

use App\Enums\FittingStatus;
use App\Models\CustomRequest;
use App\Models\FittingAppointment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FittingAppointment>
 */
class FittingAppointmentFactory extends Factory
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
            'proposed_by_user_id' => User::factory(),
            'scheduled_at' => now()->addWeek(),
            'mode' => 'in_person',
            'address' => fake()->address(),
            'instructions' => fake()->sentence(),
            'status' => FittingStatus::Proposed,
        ];
    }
}
