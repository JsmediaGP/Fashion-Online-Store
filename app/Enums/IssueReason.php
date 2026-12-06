<?php

namespace App\Enums;

enum IssueReason: string
{
    case Faulty = 'faulty';
    case WrongItem = 'wrong_item';
    case NotAsDescribed = 'not_as_described';
    case PoorFit = 'poor_fit';
    case WrongMeasurements = 'wrong_measurements';
    case ChangedMind = 'changed_mind';
    case CourierDamage = 'courier_damage';

    public function label(): string
    {
        return match ($this) {
            self::Faulty => 'Faulty or badly made',
            self::WrongItem => 'Wrong or missing item',
            self::NotAsDescribed => 'Not as described',
            self::PoorFit => 'Does not match my agreed measurements',
            self::WrongMeasurements => 'I gave the wrong measurements',
            self::ChangedMind => 'I changed my mind',
            self::CourierDamage => 'Damaged during delivery',
        };
    }

    public function explanation(): string
    {
        return match ($this) {
            self::PoorFit => 'The designer alters it for free. A refund is considered only if it cannot be fixed.',
            self::WrongMeasurements => 'The designer can offer a paid alteration. Refunds are not available.',
            self::ChangedMind => 'Return it unworn. You pay for return delivery and the original delivery is not refunded.',
            default => 'The designer covers return delivery and the refund or repair.',
        };
    }

    public function responsibleParty(): IssueParty
    {
        return in_array($this, [self::WrongMeasurements, self::ChangedMind], true)
            ? IssueParty::Customer
            : IssueParty::Designer;
    }

    /** @return list<IssueRemedy> */
    public function remedies(bool $isCustomWork): array
    {
        if (! $isCustomWork) {
            return in_array($this, [self::PoorFit, self::WrongMeasurements], true) ? [] : [IssueRemedy::Refund];
        }

        return match ($this) {
            self::ChangedMind => [],
            self::WrongMeasurements => [IssueRemedy::PaidAlteration],
            self::PoorFit => [IssueRemedy::Alteration],
            self::WrongItem => [IssueRemedy::Refund],
            default => [IssueRemedy::Alteration, IssueRemedy::Refund],
        };
    }

    /**
     * Determine whether this problem may be reported after the normal report period, because it may
     * only show once the item is worn.
     */
    public function canBeReportedLate(): bool
    {
        return $this === self::Faulty;
    }

    /** @return list<self> */
    public static function availableFor(bool $isCustomWork, bool $isLateReport = false): array
    {
        return array_values(array_filter(self::cases(), fn (self $reason): bool => $reason->remedies($isCustomWork) !== []
            && (! $isLateReport || $reason->canBeReportedLate())));
    }
}
