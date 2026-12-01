<?php

namespace App\Notifications;

class OrderIssueUpdated extends MarketplaceNotification
{
    /**
     * Create a new notification instance.
     */
    public function __construct(
        public string $issueReference,
        public string $heading,
        public string $body,
    ) {}

    protected function kind(): string
    {
        return 'order_issue_updated';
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
        return route('issues.show', $this->issueReference, false);
    }

    protected function actionLabel(): string
    {
        return 'Open case';
    }
}
