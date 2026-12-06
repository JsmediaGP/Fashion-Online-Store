<?php

namespace App\Enums;

enum FulfilmentConfirmationMethod: string
{
    case CustomerAccount = 'customer_account';
    case HandoverCode = 'handover_code';
    case DeliveryProof = 'delivery_proof';
    case TeamDecision = 'team_decision';

    public function label(): string
    {
        return match ($this) {
            self::CustomerAccount => 'Confirmed by customer',
            self::HandoverCode => 'Confirmed with handover code',
            self::DeliveryProof => 'Confirmed automatically after delivery proof',
            self::TeamDecision => 'Confirmed by the Asonex team',
        };
    }
}
