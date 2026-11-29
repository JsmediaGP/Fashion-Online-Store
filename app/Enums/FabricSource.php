<?php

namespace App\Enums;

enum FabricSource: string
{
    case Customer = 'customer';
    case Designer = 'designer';
    case Discuss = 'discuss';

    public function label(): string
    {
        return match ($this) {
            self::Customer => 'I will provide the fabric',
            self::Designer => 'Designer should source the fabric',
            self::Discuss => 'I want the designer to advise me',
        };
    }
}
