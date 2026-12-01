<?php

namespace App\Notifications;

class DesignerOrderPaid extends MarketplaceNotification
{
    /**
     * Create a new notification instance.
     */
    public function __construct(
        public string $designerOrderReference,
        public string $formattedTotal,
    ) {}

    protected function kind(): string
    {
        return 'designer_order_paid';
    }

    protected function title(): string
    {
        return 'You have a new paid order';
    }

    protected function message(): string
    {
        return "{$this->designerOrderReference} for {$this->formattedTotal} has been paid. Open it to begin processing.";
    }

    protected function path(): string
    {
        return route('designer.orders.show', $this->designerOrderReference, false);
    }

    protected function actionLabel(): string
    {
        return 'Open order';
    }
}
