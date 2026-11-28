<?php

namespace App\Enums;

enum DeliveryQuoteStatus: string
{
    case Requested = 'requested';
    case Quoted = 'quoted';
    case Accepted = 'accepted';
    case Declined = 'declined';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::Requested => 'Quote requested',
            self::Quoted => 'Quote ready',
            self::Accepted => 'Quote accepted',
            self::Declined => 'Quote declined',
            self::Expired => 'Quote expired',
        };
    }
}
