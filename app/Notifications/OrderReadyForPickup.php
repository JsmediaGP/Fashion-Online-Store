<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderReadyForPickup extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        public string $orderNumber,
        public string $designerOrderReference,
        public string $brandName,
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
            ->subject('Your FashionHub order is ready for pickup')
            ->greeting('Your order is ready')
            ->line("{$this->brandName} has prepared {$this->designerOrderReference} for pickup.")
            ->line('Open the order in your account for the pickup location and private handover code.')
            ->action('View pickup details', route('account.orders.show', $this->orderNumber));
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'order_ready_for_pickup',
            'title' => 'Your order is ready for pickup',
            'message' => "{$this->brandName} has prepared {$this->designerOrderReference}. Take your handover code when collecting it.",
            'url' => route('account.orders.show', $this->orderNumber, false),
            'order_number' => $this->orderNumber,
            'designer_order_reference' => $this->designerOrderReference,
        ];
    }
}
