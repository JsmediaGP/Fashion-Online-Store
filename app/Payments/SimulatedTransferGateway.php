<?php

namespace App\Payments;

use App\Contracts\TransferGateway;
use App\Enums\TransferStatus;
use App\Models\DesignerPayout;
use App\Models\DesignerPayoutAccount;
use RuntimeException;

/**
 * Development stand-in that moves no money. Account numbers ending in 0000 fail.
 */
class SimulatedTransferGateway implements TransferGateway
{
    public function __construct()
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Simulated transfers cannot be used in production.');
        }
    }

    public function resolveAccountName(string $bankCode, string $accountNumber): ?string
    {
        return null;
    }

    public function createRecipient(DesignerPayoutAccount $account): string
    {
        return 'SIM_RCP_'.$account->id;
    }

    public function send(DesignerPayout $payout, string $recipientCode): TransferResult
    {
        return $payout->account_last_four === '0000'
            ? new TransferResult(TransferStatus::Failed, message: 'Simulated failure: the bank rejected this account.')
            : new TransferResult(TransferStatus::Paid, 'SIM_TRF_'.$payout->id, 'Simulated transfer. No money was moved.');
    }

    public function verify(DesignerPayout $payout): TransferResult
    {
        return $this->send($payout, '');
    }
}
