<?php

namespace App\Notifications;

class DeliveryPricingNeeded extends MarketplaceNotification
{
    /**
     * Create a new notification instance.
     */
    public function __construct(
        public string $designerOrderReference,
    ) {}

    protected function kind(): string
    {
        return 'delivery_pricing_needed';
    }

    protected function title(): string
    {
        return 'A new order needs a delivery price';
    }

    protected function message(): string
    {
        return "Send a delivery price for {$this->designerOrderReference}. The customer can only pay after accepting it.";
    }

    protected function path(): string
    {
        return route('designer.orders.show', $this->designerOrderReference, false);
    }

    protected function actionLabel(): string
    {
        return 'Price delivery';
    }
}
