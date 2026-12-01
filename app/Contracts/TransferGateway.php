<?php

namespace App\Contracts;

use App\Models\DesignerPayout;
use App\Models\DesignerPayoutAccount;
use App\Payments\TransferResult;

interface TransferGateway
{
    /**
     * Look up the name the bank holds for an account, or null when it cannot be checked.
     */
    public function resolveAccountName(string $bankCode, string $accountNumber): ?string;

    public function createRecipient(DesignerPayoutAccount $account): string;

    public function send(DesignerPayout $payout, string $recipientCode): TransferResult;

    public function verify(DesignerPayout $payout): TransferResult;
}
