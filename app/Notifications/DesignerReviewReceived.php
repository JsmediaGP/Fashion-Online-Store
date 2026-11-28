<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class DesignerReviewReceived extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        public string $designerOrderReference,
        public string $customerName,
        public int $rating,
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('You received a verified customer rating')
            ->greeting('New verified rating')
            ->line("{$this->customerName} rated {$this->designerOrderReference} {$this->rating} out of 5 stars.")
            ->action('View order', route('designer.orders.show', $this->designerOrderReference));
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'designer_review_received',
            'title' => 'New verified customer rating',
            'message' => "{$this->customerName} rated {$this->designerOrderReference} {$this->rating} out of 5 stars.",
            'url' => route('designer.orders.show', $this->designerOrderReference, false),
            'designer_order_reference' => $this->designerOrderReference,
            'rating' => $this->rating,
        ];
    }
}
