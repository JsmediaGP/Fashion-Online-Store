<?php

namespace App\Enums;

enum IssueRemedy: string
{
    case Refund = 'refund';
    case Alteration = 'alteration';
    case PaidAlteration = 'paid_alteration';

    public function label(): string
    {
        return match ($this) {
            self::Refund => 'Refund',
            self::Alteration => 'Free alteration',
            self::PaidAlteration => 'Paid alteration',
        };
    }
}
