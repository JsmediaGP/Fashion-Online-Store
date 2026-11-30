<?php

namespace App\Enums;

enum CustomRequestStatus: string
{
    case Submitted = 'submitted';
    case Reviewing = 'reviewing';
    case QuoteSent = 'quote_sent';
    case ChangesRequested = 'changes_requested';
    case AwaitingDeliveryQuote = 'awaiting_delivery_quote';
    case AwaitingPayment = 'awaiting_payment';
    case Confirmed = 'confirmed';
    case InProduction = 'in_production';
    case Fitting = 'fitting';
    case Ready = 'ready';
    case Completed = 'completed';
    case Declined = 'declined';
    case Cancelled = 'cancelled';

    public function isBeforeAgreement(): bool
    {
        return in_array($this, [self::Submitted, self::Reviewing, self::ChangesRequested, self::QuoteSent], true);
    }

    public function isInProduction(): bool
    {
        return in_array($this, [self::Confirmed, self::InProduction, self::Fitting, self::Ready], true);
    }

    public function label(): string
    {
        return str($this->value)->replace('_', ' ')->title()->toString();
    }
}
