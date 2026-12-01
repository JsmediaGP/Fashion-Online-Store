<?php

namespace App\Notifications;

use App\Enums\CustomOrderAttention;

class CustomOrderReminder extends MarketplaceNotification
{
    /**
     * Create a new notification instance.
     */
    public function __construct(
        public int $customRequestId,
        public string $reference,
        public CustomOrderAttention $attention,
    ) {}

    protected function kind(): string
    {
        return 'custom_order_reminder';
    }

    protected function title(): string
    {
        return match ($this->attention) {
            CustomOrderAttention::Late => 'A custom order is late',
            CustomOrderAttention::DueSoon => 'A custom order is due soon',
            CustomOrderAttention::ProductionQuiet => 'Please share a production update',
            CustomOrderAttention::WaitingForDesigner => 'A customer is waiting for your reply',
            CustomOrderAttention::WaitingForCustomer => 'Your custom order needs you',
        };
    }

    protected function message(): string
    {
        return match ($this->attention) {
            CustomOrderAttention::Late => "{$this->reference} has passed its promised date. Tell the customer when it will be ready.",
            CustomOrderAttention::DueSoon => "{$this->reference} is due in the next few days.",
            CustomOrderAttention::ProductionQuiet => "The customer has not had an update on {$this->reference} recently.",
            CustomOrderAttention::WaitingForDesigner => "{$this->reference} is waiting for your reply.",
            CustomOrderAttention::WaitingForCustomer => "{$this->reference} is waiting for you. Open it to see the next step.",
        };
    }

    protected function path(): string
    {
        return $this->attention->remindsCustomer()
            ? route('account.custom-requests.show', $this->customRequestId, absolute: false)
            : route('designer.custom-requests.show', $this->customRequestId, absolute: false);
    }
}
