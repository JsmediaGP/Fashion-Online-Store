<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Shows in the app immediately and sends email through the queue, so a mail
 * failure can never interrupt checkout, payment or an administrative action.
 */
abstract class MarketplaceNotification extends Notification implements ShouldQueue
{
    use Queueable;

    abstract protected function kind(): string;

    abstract protected function title(): string;

    abstract protected function message(): string;

    /**
     * Get the in-app path that the recipient should open.
     */
    abstract protected function path(): string;

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    /** @return array<string, string> */
    public function viaConnections(): array
    {
        return ['database' => 'sync'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->title())
            ->greeting($this->title())
            ->line($this->message())
            ->action($this->actionLabel(), url($this->path()));
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array{kind: string, title: string, message: string, url: string}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => $this->kind(),
            'title' => $this->title(),
            'message' => $this->message(),
            'url' => $this->path(),
        ];
    }

    protected function actionLabel(): string
    {
        return 'View details';
    }
}
