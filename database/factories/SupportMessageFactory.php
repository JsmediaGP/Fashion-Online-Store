<?php

namespace Database\Factories;

use App\Enums\SupportTopic;
use App\Models\SupportMessage;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<SupportMessage>
 */
class SupportMessageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reference' => 'ASX-HELP-'.Str::upper(Str::random(8)),
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'topic' => SupportTopic::Order,
            'order_reference' => null,
            'message' => 'My delivery has not arrived and I would like to know where it is.',
        ];
    }
}
