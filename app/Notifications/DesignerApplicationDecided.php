<?php

namespace App\Notifications;

use App\Enums\DesignerApplicationStatus;

class DesignerApplicationDecided extends MarketplaceNotification
{
    /**
     * Create a new notification instance.
     */
    public function __construct(
        public DesignerApplicationStatus $status,
        public string $brandName,
        public ?string $notes = null,
    ) {}

    protected function kind(): string
    {
        return 'designer_application_decided';
    }

    protected function title(): string
    {
        return match ($this->status) {
            DesignerApplicationStatus::Approved => 'Your designer application was approved',
            DesignerApplicationStatus::RevisionRequested => 'Your designer application needs changes',
            default => 'Your designer application was not approved',
        };
    }

    protected function message(): string
    {
        return $this->status === DesignerApplicationStatus::Approved
            ? "{$this->brandName} can now open its studio and publish products."
            : trim("Review note for {$this->brandName}: {$this->notes}");
    }

    protected function path(): string
    {
        return $this->status === DesignerApplicationStatus::Approved
            ? route('designer.studio', absolute: false)
            : route('designer.application', absolute: false);
    }
}
