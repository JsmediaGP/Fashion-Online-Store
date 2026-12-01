<?php

namespace App\Notifications;

class AccountStatusChanged extends MarketplaceNotification
{
    /**
     * Create a new notification instance.
     */
    public function __construct(
        public bool $suspended,
        public ?string $reason = null,
    ) {}

    protected function kind(): string
    {
        return 'account_status_changed';
    }

    protected function title(): string
    {
        return $this->suspended ? 'Your Asonex account has been suspended' : 'Your Asonex account is active again';
    }

    protected function message(): string
    {
        return $this->suspended
            ? "You can no longer sign in. Reason: {$this->reason}"
            : 'You can sign in and use your account again.';
    }

    protected function path(): string
    {
        return route('login', absolute: false);
    }

    protected function actionLabel(): string
    {
        return 'Go to Asonex';
    }
}
