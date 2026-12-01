<?php

namespace App\Enums;

enum ProductStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Archived = 'archived';
    case TakenDown = 'taken_down';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Published => 'Published',
            self::Archived => 'Archived',
            self::TakenDown => 'Taken down',
        };
    }

    public function canBeEdited(): bool
    {
        return in_array($this, [self::Draft, self::Published], true);
    }
}
