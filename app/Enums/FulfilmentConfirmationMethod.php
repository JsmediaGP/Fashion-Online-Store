<?php

namespace App\Enums;

enum FulfilmentConfirmationMethod: string
{
    case CustomerAccount = 'customer_account';
    case HandoverCode = 'handover_code';

    public function label(): string
    {
        return match ($this) {
            self::CustomerAccount => 'Confirmed by customer',
            self::HandoverCode => 'Confirmed with handover code',
        };
    }
}
