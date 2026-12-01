<?php

namespace App\Services;

use Illuminate\Support\Str;

class AccountNameMatcher
{
    private const IGNORED = ['mr', 'mrs', 'miss', 'ms', 'dr', 'ltd', 'limited', 'nig', 'nigeria', 'enterprise', 'enterprises', 'and', 'the'];

    /**
     * Decide whether a bank account name clearly belongs to a person or brand.
     */
    public function matches(string $accountName, string $personName, string $brandName): bool
    {
        $account = $this->words($accountName);
        $person = $this->words($personName);
        $brand = $this->words($brandName);

        $sharedWithPerson = count(array_intersect($person, $account));
        $isPerson = count($person) >= 2 && $sharedWithPerson >= 2;
        $isBrand = $brand !== [] && array_diff($brand, $account) === [];

        return $isPerson || $isBrand;
    }

    /** @return list<string> */
    private function words(string $name): array
    {
        $words = preg_split('/[^a-z0-9]+/', Str::lower(Str::ascii($name)), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_unique(array_filter($words, fn (string $word): bool => strlen($word) > 1 && ! in_array($word, self::IGNORED, true))));
    }
}
