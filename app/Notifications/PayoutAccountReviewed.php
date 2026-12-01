<?php

namespace App\Notifications;

class PayoutAccountReviewed extends MarketplaceNotification
{
    /**
     * Create a new notification instance.
     */
    public function __construct(
        public string $heading,
        public string $body,
    ) {}

    protected function kind(): string
    {
        return 'payout_account_reviewed';
    }

    protected function title(): string
    {
        return $this->heading;
    }

    protected function message(): string
    {
        return $this->body;
    }

    protected function path(): string
    {
        return route('designer.payout-account', absolute: false);
    }

    protected function actionLabel(): string
    {
        return 'View payout details';
    }
}
