<?php

namespace App\Enums;

enum FulfilmentMethod: string
{
    case Delivery = 'delivery';
    case Pickup = 'pickup';
    case LocalDelivery = 'local_delivery';
    case TerminalDelivery = 'terminal_delivery';
    case CourierDelivery = 'courier_delivery';

    public function label(): string
    {
        return match ($this) {
            self::Delivery => 'Home delivery',
            self::Pickup => 'Designer pickup',
            self::LocalDelivery => 'Local rider delivery',
            self::TerminalDelivery => 'Terminal / park waybill',
            self::CourierDelivery => 'Courier / logistics delivery',
        };
    }

    public function requiresQuote(): bool
    {
        return $this !== self::Pickup;
    }
}
