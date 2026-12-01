<?php

namespace App\Notifications;

class ProductTakenDown extends MarketplaceNotification
{
    /**
     * Create a new notification instance.
     */
    public function __construct(
        public string $productName,
        public string $reason = '',
        public bool $restored = false,
    ) {}

    protected function kind(): string
    {
        return 'product_moderated';
    }

    protected function title(): string
    {
        return $this->restored ? 'Your product was returned to drafts' : 'Your product was taken down';
    }

    protected function message(): string
    {
        return $this->restored
            ? "{$this->productName} can be edited and published again."
            : "{$this->productName} is no longer visible to shoppers. Reason: {$this->reason}";
    }

    protected function path(): string
    {
        return route('designer.products.index', absolute: false);
    }

    protected function actionLabel(): string
    {
        return 'View products';
    }
}
