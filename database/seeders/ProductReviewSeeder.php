<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Models\OrderItem;
use Illuminate\Database\Seeder;

class ProductReviewSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $orderItems = OrderItem::query()
            ->whereNotNull('product_id')
            ->whereHas('designerOrder', fn ($query) => $query->where('status', OrderStatus::Delivered))
            ->whereDoesntHave('review')
            ->with(['designerOrder.order.user', 'product'])
            ->orderBy('id')
            ->get();

        foreach ($orderItems as $index => $orderItem) {
            $customer = $orderItem->designerOrder->order->user;

            if (! $customer || ! $orderItem->product) {
                continue;
            }

            $orderItem->review()->create([
                'product_id' => $orderItem->product->id,
                'user_id' => $customer->id,
                'rating' => $index % 3 === 0 ? 5 : 4,
                'comment' => $index % 2 === 0
                    ? 'The quality, fit and finishing were excellent.'
                    : 'Beautifully made and exactly as shown on the product page.',
                'published_at' => now()->subDay(),
            ]);
        }
    }
}
