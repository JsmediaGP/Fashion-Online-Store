<?php

namespace App\Enums;

enum UserRole: string
{
    case Customer = 'customer';
    case Designer = 'designer';
    case Staff = 'staff';
    case Administrator = 'administrator';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function canReviewDesignerApplications(): bool
    {
        return in_array($this, [self::Staff, self::Administrator], true);
    }
}
