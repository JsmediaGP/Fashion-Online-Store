<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Models\DesignerOrder;
use App\Models\OrderFulfilment;
use Illuminate\Database\Seeder;

class OrderFulfilmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $designerOrder = DesignerOrder::query()
            ->whereIn('status', [OrderStatus::Shipped, OrderStatus::ReadyForPickup])
            ->whereDoesntHave('fulfilment')
            ->first();

        if ($designerOrder) {
            OrderFulfilment::factory()->for($designerOrder)->create([
                'dispatched_at' => $designerOrder->status === OrderStatus::Shipped ? now() : null,
                'ready_for_pickup_at' => $designerOrder->status === OrderStatus::ReadyForPickup ? now() : null,
            ]);
        }
    }
}
