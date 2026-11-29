<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class CustomRequestUpdated extends Notification
{
    public function __construct(public string $title, public string $message, public string $url) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array{title: string, message: string, url: string}
     */
    public function toArray(object $notifiable): array
    {
        return ['title' => $this->title, 'message' => $this->message, 'url' => $this->url];
    }
}
