<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderDeliveryConfirmed extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        public string $designerOrderReference,
        public string $customerName,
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
            ->subject('Customer confirmed delivery')
            ->greeting('Delivery confirmed')
            ->line("{$this->customerName} confirmed receipt of {$this->designerOrderReference}.")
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
            'kind' => 'delivery_confirmed',
            'title' => 'Delivery confirmed',
            'message' => "{$this->customerName} confirmed receipt of {$this->designerOrderReference}.",
            'url' => route('designer.orders.show', $this->designerOrderReference, false),
            'designer_order_reference' => $this->designerOrderReference,
        ];
    }
}
