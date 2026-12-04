<?php

namespace App\Contracts;

use App\Exceptions\PaymentGatewayException;

interface BankDirectory
{
    /**
     * Nigerian banks designers can be paid into, keyed by bank code and sorted by name.
     *
     * @return array<string, string>
     */
    public function banks(): array;

    /**
     * Look up the name the bank holds for an account.
     *
     * @throws PaymentGatewayException when the bank cannot find the account
     */
    public function resolveAccountName(string $bankCode, string $accountNumber): string;
}
