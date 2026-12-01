<?php

namespace App\Notifications;

class PaymentConfirmed extends MarketplaceNotification
{
    /**
     * Create a new notification instance.
     */
    public function __construct(
        public string $orderNumber,
        public string $formattedAmount,
    ) {}

    protected function kind(): string
    {
        return 'payment_confirmed';
    }

    protected function title(): string
    {
        return 'Payment confirmed';
    }

    protected function message(): string
    {
        return "We received {$this->formattedAmount} for order {$this->orderNumber}. The designer can now begin your order.";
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
