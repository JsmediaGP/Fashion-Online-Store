<?php

namespace App\Enums;

enum TransferStatus: string
{
    case PendingApproval = 'pending_approval';
    case Processing = 'processing';
    case Paid = 'paid';
    case Failed = 'failed';
    case Rejected = 'rejected';
    case Reversed = 'reversed';

    public function label(): string
    {
        return match ($this) {
            self::PendingApproval => 'Waiting for approval',
            self::Processing => 'Being sent',
            self::Paid => 'Paid',
            self::Failed => 'Failed',
            self::Rejected => 'Not approved',
            self::Reversed => 'Returned by bank',
        };
    }
}
