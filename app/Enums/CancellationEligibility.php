<?php

namespace App\Enums;

enum CancellationEligibility: string
{
    case NoPayment = 'no_payment';
    case FullRefund = 'full_refund';
    case ManualReview = 'manual_review';

    public function label(): string
    {
        return match ($this) {
            self::NoPayment => 'No payment collected',
            self::FullRefund => 'Full refund recommended',
            self::ManualReview => 'Manual refund review',
        };
    }
}
