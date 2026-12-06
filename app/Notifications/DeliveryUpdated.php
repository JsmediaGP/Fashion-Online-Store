<?php

namespace App\Notifications;

class DeliveryUpdated extends MarketplaceNotification
{
    /**
     * Create a new notification instance.
     */
    public function __construct(
        public string $heading,
        public string $body,
        public string $link,
        public string $linkLabel = 'View order',
    ) {}

    protected function kind(): string
    {
        return 'delivery_updated';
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
        return $this->link;
    }

    protected function actionLabel(): string
    {
        return $this->linkLabel;
    }
}
