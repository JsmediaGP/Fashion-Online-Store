<?php

namespace Database\Factories;

use App\Enums\DeliveryQuoteStatus;
use App\Enums\FulfilmentMethod;
use App\Enums\OrderStatus;
use App\Models\DeliveryQuote;
use App\Models\DesignerOrder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DeliveryQuote>
 */
class DeliveryQuoteFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'designer_order_id' => DesignerOrder::factory()->state([
                'status' => OrderStatus::AwaitingDeliveryQuote,
                'fulfilment_method' => FulfilmentMethod::CourierDelivery,
            ]),
            'status' => DeliveryQuoteStatus::Requested,
            'fulfilment_method' => FulfilmentMethod::CourierDelivery,
            'origin_state' => 'Lagos',
            'origin_city' => 'Ikeja',
            'destination_state' => 'Osun',
            'destination_city' => 'Ile-Ife',
            'provider_name' => null,
            'service_name' => null,
            'origin_terminal' => null,
            'destination_terminal' => null,
            'delivery_fee_minor' => 0,
            'packaging_fee_minor' => 0,
            'service_fee_minor' => 0,
            'total_fee_minor' => 0,
            'estimated_min_days' => null,
            'estimated_max_days' => null,
            'designer_note' => null,
            'revision' => 0,
            'expires_at' => null,
            'quoted_at' => null,
            'accepted_at' => null,
            'declined_at' => null,
        ];
    }
}
