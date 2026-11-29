<?php

namespace Database\Factories;

use App\Enums\CustomQuoteStatus;
use App\Models\CustomQuote;
use App\Models\CustomRequest;
use App\Models\DesignerProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CustomQuote>
 */
class CustomQuoteFactory extends Factory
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
            'designer_profile_id' => fn (): int => DesignerProfile::query()->inRandomOrder()->firstOrFail()->id,
            'version' => 1,
            'status' => CustomQuoteStatus::Sent,
            'line_items' => [['description' => 'Design and tailoring', 'amount_minor' => 10000000]],
            'subtotal_minor' => 10000000,
            'production_days' => 14,
            'expected_completion_date' => now()->addDays(14),
            'expires_at' => now()->addDays(5),
        ];
    }
}
