<?php

namespace App\Enums;

enum CustomQuoteStatus: string
{
    case Sent = 'sent';
    case Accepted = 'accepted';
    case Superseded = 'superseded';
    case Declined = 'declined';
    case Expired = 'expired';
}
