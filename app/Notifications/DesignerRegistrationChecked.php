<?php

namespace App\Notifications;

class DesignerRegistrationChecked extends MarketplaceNotification
{
    /**
     * Create a new notification instance.
     */
    public function __construct(
        public string $brandName,
        public string $registrationLabel,
        public string $registrationNumber,
    ) {}

    protected function kind(): string
    {
        return 'designer_registration_checked';
    }

    protected function title(): string
    {
        return 'Your business registration was confirmed';
    }

    protected function message(): string
    {
        return "Our team checked the {$this->registrationLabel} {$this->registrationNumber} for {$this->brandName}. Once your shop is live, it will show a Registered business badge.";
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
