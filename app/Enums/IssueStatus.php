<?php

namespace App\Enums;

enum IssueStatus: string
{
    case AwaitingDesigner = 'awaiting_designer';
    case UnderReview = 'under_review';
    case AwaitingReturn = 'awaiting_return';
    case ReturnInTransit = 'return_in_transit';
    case InAlteration = 'in_alteration';
    case AlterationReturned = 'alteration_returned';
    case AwaitingFeeAcceptance = 'awaiting_fee_acceptance';
    case RefundPending = 'refund_pending';
    case Resolved = 'resolved';
    case Rejected = 'rejected';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::AwaitingDesigner => 'Waiting for designer',
            self::UnderReview => 'Under Asonex review',
            self::AwaitingReturn => 'Waiting for return',
            self::ReturnInTransit => 'Return on the way',
            self::InAlteration => 'Being altered',
            self::AlterationReturned => 'Altered and sent back',
            self::AwaitingFeeAcceptance => 'Waiting for customer',
            self::RefundPending => 'Refund due',
            self::Resolved => 'Resolved',
            self::Rejected => 'Not approved',
            self::Closed => 'Closed',
        };
    }

    public function isOpen(): bool
    {
        return ! in_array($this, self::finished(), true);
    }

    /** @return list<self> */
    public static function finished(): array
    {
        return [self::Resolved, self::Rejected, self::Closed];
    }
}
