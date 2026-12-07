<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Models\DesignerOrder;
use App\Models\DesignerReview;

class DesignerReviewSeeder extends DemoSeeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $designerOrder = DesignerOrder::query()
            ->where('status', OrderStatus::Delivered)
            ->whereNotNull('designer_profile_id')
            ->whereDoesntHave('review')
            ->with(['order.user', 'designerProfile'])
            ->first();

        $customer = $designerOrder?->order->user;
        $profile = $designerOrder?->designerProfile;

        if ($designerOrder && $customer && $profile) {
            DesignerReview::factory()->forPurchase(
                $designerOrder,
                $customer,
                $profile,
            )->create();
        }
    }
}
