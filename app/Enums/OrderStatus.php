<?php

namespace App\Enums;

enum OrderStatus: string
{
    case AwaitingDeliveryQuote = 'awaiting_delivery_quote';
    case AwaitingPayment = 'awaiting_payment';
    case Confirmed = 'confirmed';
    case Processing = 'processing';
    case Shipped = 'shipped';
    case ReadyForPickup = 'ready_for_pickup';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::AwaitingDeliveryQuote => 'Awaiting delivery quote',
            self::AwaitingPayment => 'Awaiting payment',
            self::Confirmed => 'Confirmed',
            self::Processing => 'Processing',
            self::Shipped => 'Shipped',
            self::ReadyForPickup => 'Ready for pickup',
            self::Delivered => 'Delivered',
            self::Cancelled => 'Cancelled',
        };
    }
}
