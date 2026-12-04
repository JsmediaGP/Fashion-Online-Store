<?php

namespace App\Enums;

enum BusinessRegistrationType: string
{
    case CacCompany = 'cac_company';
    case CacBusinessName = 'cac_business_name';
    case Smedan = 'smedan';

    public function label(): string
    {
        return match ($this) {
            self::CacCompany => 'CAC company (RC number)',
            self::CacBusinessName => 'CAC business name (BN number)',
            self::Smedan => 'SMEDAN certificate',
        };
    }

    public function numberLabel(): string
    {
        return match ($this) {
            self::CacCompany => 'RC number',
            self::CacBusinessName => 'BN number',
            self::Smedan => 'SMEDAN registration number',
        };
    }

    /**
     * Where a reviewer can look the number up by hand.
     */
    public function lookupUrl(): string
    {
        return match ($this) {
            self::CacCompany, self::CacBusinessName => 'https://search.cac.gov.ng/home',
            self::Smedan => 'https://smedan.gov.ng',
        };
    }
}
