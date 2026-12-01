<?php

namespace App\Notifications;

class DeliveryQuoteReady extends MarketplaceNotification
{
    /**
     * Create a new notification instance.
     */
    public function __construct(
        public string $orderNumber,
        public string $brandName,
        public string $formattedTotal,
    ) {}

    protected function kind(): string
    {
        return 'delivery_quote_ready';
    }

    protected function title(): string
    {
        return 'Your delivery price is ready';
    }

    protected function message(): string
    {
        return "{$this->brandName} priced delivery at {$this->formattedTotal} for order {$this->orderNumber}. Accept it to continue to payment.";
    }

    protected function path(): string
    {
        return route('account.orders.show', $this->orderNumber, false);
    }

    protected function actionLabel(): string
    {
        return 'Review delivery price';
    }
}
