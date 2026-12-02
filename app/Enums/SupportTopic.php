<?php

namespace App\Enums;

enum SupportTopic: string
{
    case Order = 'order';
    case CustomOrder = 'custom_order';
    case Payment = 'payment';
    case Selling = 'selling';
    case Account = 'account';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Order => 'An order or delivery',
            self::CustomOrder => 'A custom order',
            self::Payment => 'A payment or refund',
            self::Selling => 'Selling on Asonex',
            self::Account => 'My account',
            self::Other => 'Something else',
        };
    }
}
