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

    /**
     * Tailwind classes for the coloured status badge.
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Submitted => 'bg-blue-50 text-blue-700 ring-blue-600/15 dark:bg-blue-500/10 dark:text-blue-300',
            self::Reviewing,
            self::ChangesRequested => 'bg-amber-50 text-amber-800 ring-amber-600/20 dark:bg-amber-500/10 dark:text-amber-300',
            self::QuoteSent,
            self::AwaitingDeliveryQuote,
            self::AwaitingPayment => 'bg-violet-50 text-violet-700 ring-violet-600/15 dark:bg-violet-500/10 dark:text-violet-300',
            self::Confirmed,
            self::InProduction,
            self::Fitting => 'bg-emerald-50 text-emerald-700 ring-emerald-600/15 dark:bg-emerald-500/10 dark:text-emerald-300',
            self::Ready => 'bg-cyan-50 text-cyan-700 ring-cyan-600/15 dark:bg-cyan-500/10 dark:text-cyan-300',
            self::Completed => 'bg-zinc-100 text-zinc-700 ring-zinc-600/10 dark:bg-zinc-800 dark:text-zinc-300',
            self::Declined,
            self::Cancelled => 'bg-red-50 text-red-700 ring-red-600/15 dark:bg-red-500/10 dark:text-red-300',
        };
    }
}
