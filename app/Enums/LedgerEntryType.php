<?php

namespace App\Enums;

enum LedgerEntryType: string
{
    case AdvanceEarned = 'advance_earned';
    case AdvanceCancelled = 'advance_cancelled';
    case OrderSettled = 'order_settled';
    case PayoutReserved = 'payout_reserved';
    case PayoutReturned = 'payout_returned';
    case RefundRecovered = 'refund_recovered';

    public function label(): string
    {
        return match ($this) {
            self::AdvanceEarned => 'Upfront payment earned',
            self::AdvanceCancelled => 'Upfront payment cancelled',
            self::OrderSettled => 'Order settled',
            self::PayoutReserved => 'Payout',
            self::PayoutReturned => 'Payout returned',
            self::RefundRecovered => 'Refund recovered',
        };
    }
}
