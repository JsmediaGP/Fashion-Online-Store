<?php

namespace App\Enums;

enum PayoutAccountStatus: string
{
    case Pending = 'pending';
    case Verified = 'verified';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Being checked',
            self::Verified => 'Verified',
            self::Rejected => 'Needs changes',
        };
    }
}
