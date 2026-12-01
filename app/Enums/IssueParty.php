<?php

namespace App\Enums;

enum IssueParty: string
{
    case Customer = 'customer';
    case Designer = 'designer';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
