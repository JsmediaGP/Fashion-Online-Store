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
        return match ($this->status) {
            DesignerApplicationStatus::Approved => "Welcome to Asonex. {$this->brandName} is approved, so you can now open your studio, add your bank details and publish products.",
            DesignerApplicationStatus::RevisionRequested => "Our team asked for changes to the application for {$this->brandName}: {$this->note()} Update your application and send it again, and we will review it.",
            default => "We could not approve the application for {$this->brandName}. Reason: {$this->note()} You can update your application and apply again.",
        };
    }

    /**
     * The reviewer's note as a full sentence, so the next sentence reads cleanly after it.
     */
    private function note(): string
    {
        $note = trim((string) $this->notes);

        return preg_match('/[.!?]$/', $note) === 1 ? $note : $note.'.';
    }

    protected function path(): string
    {
        return $this->status === DesignerApplicationStatus::Approved
            ? route('designer.studio', absolute: false)
            : route('designer.application', absolute: false);
    }

    protected function actionLabel(): string
    {
        return match ($this->status) {
            DesignerApplicationStatus::Approved => 'Open your studio',
            DesignerApplicationStatus::RevisionRequested => 'Update your application',
            default => 'View your application',
        };
    }
}
