<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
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
            'order_number' => 'FH-'.fake()->unique()->numerify('##########'),
            'status' => OrderStatus::AwaitingPayment,
            'payment_status' => PaymentStatus::Pending,
            'currency' => 'NGN',
            'subtotal_minor' => 4500000,
            'delivery_fee_minor' => 0,
            'total_minor' => 4500000,
            'contact_name' => fake()->name(),
            'contact_email' => fake()->safeEmail(),
            'contact_phone' => '+2348012345678',
            'address_line_one' => '12 Allen Avenue',
            'address_line_two' => null,
            'city' => 'Ikeja',
            'state' => 'Lagos',
            'delivery_instructions' => null,
            'customer_note' => null,
            'placed_at' => now(),
        ];
    }
}
