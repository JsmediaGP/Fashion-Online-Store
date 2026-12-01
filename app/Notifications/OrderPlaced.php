<?php

namespace App\Notifications;

class OrderPlaced extends MarketplaceNotification
{
    /**
     * Create a new notification instance.
     */
    public function __construct(
        public string $orderNumber,
        public string $formattedTotal,
        public bool $awaitingDeliveryQuote,
    ) {}

    protected function kind(): string
    {
        return 'order_placed';
    }

    protected function title(): string
    {
        return 'We received your order';
    }

    protected function message(): string
    {
        return $this->awaitingDeliveryQuote
            ? "Order {$this->orderNumber} was placed. The designer will send a delivery price before you pay."
            : "Order {$this->orderNumber} for {$this->formattedTotal} was placed. Complete payment to send it to the designer.";
    }

    protected function path(): string
    {
        return route('account.orders.show', $this->orderNumber, false);
    }

    protected function actionLabel(): string
    {
        return 'View order';
    }
}
