<?php

namespace Database\Factories;

use App\Enums\FulfilmentMethod;
use App\Enums\OrderStatus;
use App\Models\DesignerOrder;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DesignerOrder>
 */
class DesignerOrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'designer_profile_id' => null,
            'reference' => 'FH-DES-'.fake()->unique()->numerify('########'),
            'designer_brand_name' => fake()->company(),
            'status' => OrderStatus::AwaitingPayment,
            'fulfilment_method' => FulfilmentMethod::Delivery,
            'subtotal_minor' => 4500000,
            'delivery_fee_minor' => 0,
            'total_minor' => 4500000,
            'pickup_address' => null,
            'tracking_reference' => null,
            'fulfilment_note' => null,
            'cancellation_reason' => null,
            'confirmed_at' => null,
            'processing_at' => null,
            'shipped_at' => null,
            'ready_for_pickup_at' => null,
            'delivered_at' => null,
            'cancelled_at' => null,
        ];
    }
}
