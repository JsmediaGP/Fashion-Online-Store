<?php

namespace App\Notifications;

use App\Models\SupportMessage;
use Illuminate\Notifications\AnonymousNotifiable;

class SupportMessageReceived extends MarketplaceNotification
{
    /**
     * Create a new notification instance.
     */
    public function __construct(public SupportMessage $supportMessage) {}

    /**
     * The support inbox gets email only; the team also sees it in the app.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return $notifiable instanceof AnonymousNotifiable ? ['mail'] : ['database'];
    }

    protected function kind(): string
    {
        return 'support_message_received';
    }

    protected function title(): string
    {
        return 'New message from '.$this->supportMessage->name;
    }

    protected function message(): string
    {
        return "{$this->supportMessage->topic->label()}: ".str($this->supportMessage->message)->limit(120);
    }

    protected function path(): string
    {
        return route('admin.support-messages.index', absolute: false);
    }

    protected function actionLabel(): string
    {
        return 'Open messages';
    }
}
