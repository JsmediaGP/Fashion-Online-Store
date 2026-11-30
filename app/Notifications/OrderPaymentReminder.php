<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderPaymentReminder extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        public string $orderNumber,
        public string $formattedTotal,
        public int $hoursRemaining,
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
            ->subject('Complete payment for your Asonex order')
            ->greeting('Your order is still reserved')
            ->line("Order {$this->orderNumber} for {$this->formattedTotal} has not been paid for yet.")
            ->line("Pay within the next {$this->hoursRemaining} hours to keep your items. After that, the order is cancelled and the items become available to other shoppers.")
            ->line('If you have already paid, open your order and choose Verify my payment.')
            ->action('Pay for your order', route('account.orders.show', $this->orderNumber));
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'order_payment_reminder',
            'title' => 'Complete payment for your order',
            'message' => "Pay {$this->formattedTotal} for {$this->orderNumber} within {$this->hoursRemaining} hours to keep your items.",
            'url' => route('account.orders.show', $this->orderNumber, false),
            'order_number' => $this->orderNumber,
        ];
    }
}
