<?php

namespace App\Enums;

enum CancellationRequestStatus: string
{
    case PendingReview = 'pending_review';
    case RefundPending = 'refund_pending';
    case Refunded = 'refunded';
    case Rejected = 'rejected';
    case CancelledNoRefund = 'cancelled_no_refund';

    public function label(): string
    {
        return str($this->value)->replace('_', ' ')->title()->toString();
    }

    public function isOpen(): bool
    {
        return in_array($this, [self::PendingReview, self::RefundPending], true);
    }
}
