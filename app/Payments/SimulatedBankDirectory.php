<?php

namespace App\Payments;

use App\Contracts\BankDirectory;
use App\Exceptions\PaymentGatewayException;
use Illuminate\Support\Str;

/**
 * Bank lookups for automated tests. Numbers ending in 0404 do not exist, numbers ending in 1111
 * belong to somebody else, and every other number belongs to the signed-in designer.
 */
class SimulatedBankDirectory implements BankDirectory
{
    public function banks(): array
    {
        /** @var array<string, string> $banks */
        $banks = (array) config('marketplace.banks');

        return $banks;
    }

    public function resolveAccountName(string $bankCode, string $accountNumber): string
    {
        if (str_ends_with($accountNumber, '0404')) {
            throw new PaymentGatewayException('We could not find this account. Check the bank and the account number.');
        }

        if (str_ends_with($accountNumber, '1111')) {
            return 'SIMULATED OTHER PERSON';
        }

        return Str::upper(Str::ascii(trim((string) auth()->user()?->name))) ?: 'DEMO ACCOUNT HOLDER';
    }
}
