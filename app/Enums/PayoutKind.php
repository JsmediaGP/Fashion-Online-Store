<?php

namespace App\Enums;

enum PayoutKind: string
{
    case Advance = 'advance';
    case Final = 'final';

    public function label(): string
    {
        return match ($this) {
            self::Advance => 'Upfront',
            self::Final => 'Final',
        };
    }
}
