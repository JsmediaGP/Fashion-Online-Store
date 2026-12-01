<?php

namespace App\Enums;

enum PayoutStatus: string
{
    case Holding = 'holding';
    case OnHold = 'on_hold';
    case Eligible = 'eligible';
    case NotPayable = 'not_payable';

    public function label(): string
    {
        return match ($this) {
            self::Holding => 'Waiting for the report period to end',
            self::OnHold => 'On hold because of an open case',
            self::Eligible => 'Ready for payout',
            self::NotPayable => 'Nothing to pay out',
        };
    }
}
