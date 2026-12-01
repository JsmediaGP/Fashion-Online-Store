<?php

namespace App\Enums;

enum CustomOrderAttention: string
{
    case Late = 'late';
    case WaitingForDesigner = 'waiting_for_designer';
    case ProductionQuiet = 'production_quiet';
    case WaitingForCustomer = 'waiting_for_customer';
    case DueSoon = 'due_soon';

    public function label(): string
    {
        return match ($this) {
            self::Late => 'Late',
            self::WaitingForDesigner => 'Designer has not replied',
            self::ProductionQuiet => 'No production update',
            self::WaitingForCustomer => 'Waiting for customer',
            self::DueSoon => 'Due soon',
        };
    }

    public function remindsCustomer(): bool
    {
        return $this === self::WaitingForCustomer;
    }

    public function isUrgent(): bool
    {
        return $this === self::Late;
    }
}
