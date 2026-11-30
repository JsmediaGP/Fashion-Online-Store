<?php

namespace App\Enums;

enum CancellationRequester: string
{
    case Customer = 'customer';
    case Designer = 'designer';
    case Administrator = 'administrator';
    case System = 'system';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
