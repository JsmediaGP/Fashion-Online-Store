<?php

namespace Database\Factories;

use App\Enums\CouponType;
use App\Models\Coupon;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Coupon>
 */
class CouponFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'ASX'.Str::upper(Str::random(6)),
            'description' => null,
            'type' => CouponType::Percent,
            'value' => 50,
            'minimum_order_minor' => null,
            'max_redemptions' => null,
            'max_per_customer' => 1,
            'starts_at' => null,
            'ends_at' => null,
            'is_active' => true,
        ];
    }
}
