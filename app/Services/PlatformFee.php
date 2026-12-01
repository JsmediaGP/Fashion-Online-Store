<?php

namespace App\Services;

use App\Models\DesignerOrder;

class PlatformFee
{
    /**
     * Calculate the fee a customer pays once for the items in a checkout.
     */
    public function calculate(int $itemsMinor): int
    {
        if ($itemsMinor <= 0) {
            return 0;
        }

        $fee = (int) round($itemsMinor * (float) config('marketplace.platform_fee.percent') / 100);

        return min(max($fee, (int) config('marketplace.platform_fee.minimum_minor')), (int) config('marketplace.platform_fee.maximum_minor'));
    }

    /**
     * Get the part of the checkout fee that belongs to a designer order, or to some of its items.
     */
    public function shareFor(DesignerOrder $designerOrder, ?int $itemsMinor = null): int
    {
        $order = $designerOrder->order;

        if ($order->subtotal_minor <= 0) {
            return 0;
        }

        return (int) round($order->platform_fee_minor * min($itemsMinor ?? $designerOrder->subtotal_minor, $order->subtotal_minor) / $order->subtotal_minor);
    }
}
