<?php

namespace App\Notifications;

class DesignerPayoutUpdated extends MarketplaceNotification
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
        return 'designer_payout_updated';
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
        return route('designer.earnings', absolute: false);
    }

    protected function actionLabel(): string
    {
        return 'View earnings';
    }
}
