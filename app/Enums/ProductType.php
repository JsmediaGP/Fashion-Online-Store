<?php

namespace App\Enums;

enum ProductType: string
{
    case ReadyToWear = 'ready_to_wear';
    case MadeToOrder = 'made_to_order';

    public function label(): string
    {
        return match ($this) {
            self::ReadyToWear => 'Ready-to-wear',
            self::MadeToOrder => 'Made-to-order',
        };
    }
}
