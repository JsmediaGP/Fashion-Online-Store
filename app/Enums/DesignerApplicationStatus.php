<?php

namespace App\Enums;

enum DesignerApplicationStatus: string
{
    case Draft = 'draft';
    case UnderReview = 'under_review';
    case RevisionRequested = 'revision_requested';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function canBeEdited(): bool
    {
        return in_array($this, [self::Draft, self::RevisionRequested, self::Rejected], true);
    }

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::UnderReview => 'Under review',
            self::RevisionRequested => 'Changes requested',
            self::Approved => 'Approved',
            self::Rejected => 'Rejected',
        };
    }
}
