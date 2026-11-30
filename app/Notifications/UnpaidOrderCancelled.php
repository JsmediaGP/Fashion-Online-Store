<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class UnpaidOrderCancelled extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        public string $orderNumber,
        public string $reason,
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
            ->subject('Your unpaid Asonex order was cancelled')
            ->greeting('Your order was cancelled')
            ->line("Order {$this->orderNumber} was cancelled. {$this->reason}")
            ->line('You can order again while the items are still available.')
            ->line('If you paid before this message, we will arrange a refund.')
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
            'kind' => 'unpaid_order_cancelled',
            'title' => 'Your unpaid order was cancelled',
            'message' => "{$this->orderNumber} was cancelled. {$this->reason}",
            'url' => route('account.orders.show', $this->orderNumber, false),
            'order_number' => $this->orderNumber,
        ];
    }
}
