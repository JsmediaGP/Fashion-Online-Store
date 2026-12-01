<?php

namespace App\Enums;

enum IdentityDocument: string
{
    case NationalId = 'national_id';
    case Passport = 'passport';
    case DriversLicence = 'drivers_licence';
    case VotersCard = 'voters_card';

    public function label(): string
    {
        return match ($this) {
            self::NationalId => 'National ID (NIN)',
            self::Passport => 'International passport',
            self::DriversLicence => 'Driver’s licence',
            self::VotersCard => 'Voter’s card',
        };
    }
}
