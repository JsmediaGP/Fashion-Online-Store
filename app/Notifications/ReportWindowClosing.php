<?php

namespace App\Notifications;

class ReportWindowClosing extends MarketplaceNotification
{
    /**
     * Create a new notification instance.
     */
    public function __construct(
        public string $orderNumber,
        public string $designerOrderReference,
    ) {}

    protected function kind(): string
    {
        return 'report_window_closing';
    }

    protected function title(): string
    {
        return 'Is everything okay with your order?';
    }

    protected function message(): string
    {
        $hours = (int) config('marketplace.report_reminder_hours');

        return "You have less than {$hours} hours to report a problem with {$this->designerOrderReference}. If everything is fine, you do not need to do anything.";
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
