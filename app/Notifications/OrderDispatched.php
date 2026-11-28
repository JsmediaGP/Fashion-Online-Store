<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderDispatched extends Notification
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
            ->subject('Your FashionHub order has been dispatched')
            ->greeting('Your order is on the way')
            ->line("{$this->brandName} has dispatched {$this->designerOrderReference}.")
            ->line('Track the shipment in your account and keep your private handover code secure until you receive the order.')
            ->action('View order', route('account.orders.show', $this->orderNumber));
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'order_dispatched',
            'title' => 'Your order has been dispatched',
            'message' => "{$this->brandName} has dispatched {$this->designerOrderReference}. Track the shipment and keep your handover code private.",
            'url' => route('account.orders.show', $this->orderNumber, false),
            'order_number' => $this->orderNumber,
            'designer_order_reference' => $this->designerOrderReference,
        ];
    }
}
