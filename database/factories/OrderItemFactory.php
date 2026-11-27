<?php

namespace Database\Factories;

use App\Models\DesignerOrder;
use App\Models\OrderItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderItem>
 */
class OrderItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'designer_order_id' => DesignerOrder::factory(),
            'product_id' => null,
            'product_variant_id' => null,
            'product_name' => 'Adire Wrap Dress',
            'product_slug' => 'adire-wrap-dress',
            'designer_brand_name' => 'Ayo Stitches',
            'sku' => fake()->unique()->bothify('SKU-####-???'),
            'size' => 'M',
            'color_name' => 'Indigo',
            'color_hex' => '#243b6b',
            'image_path' => null,
            'unit_price_minor' => 4500000,
            'quantity' => 1,
            'line_total_minor' => 4500000,
        ];
    }
}
