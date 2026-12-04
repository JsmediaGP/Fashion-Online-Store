<?php

namespace App\Notifications;

class DesignerApplicationReceived extends MarketplaceNotification
{
    /**
     * Create a new notification instance.
     */
    public function __construct(public string $brandName) {}

    protected function kind(): string
    {
        return 'designer_application_received';
    }

    protected function title(): string
    {
        return 'We received your designer application';
    }

    protected function message(): string
    {
        return "Thank you for applying to sell {$this->brandName} on Asonex. Your application is now under review, and we will email you as soon as our team has made a decision.";
    }

    protected function path(): string
    {
        return route('designer.application', absolute: false);
    }

    protected function actionLabel(): string
    {
        return 'View your application';
    }
}
