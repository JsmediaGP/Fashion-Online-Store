<?php

namespace App\Payments;

use App\Contracts\TransferGateway;
use App\Enums\TransferStatus;
use App\Exceptions\PaymentGatewayException;
use App\Models\DesignerPayout;
use App\Models\DesignerPayoutAccount;
use App\Services\PaymentLog;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Development stand-in that moves no money. Transfers to account numbers ending in 0000 fail.
 */
class SimulatedTransferGateway implements TransferGateway
{
    public function __construct(private PaymentLog $log)
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Simulated transfers cannot be used in production.');
        }
    }

    /**
     * The bank "knows" the signed-in designer's name, except for numbers ending in 1111 which belong to somebody else
     * and numbers ending in 0404 which do not exist.
     */
    public function resolveAccountName(string $bankCode, string $accountNumber): string
    {
        if (str_ends_with($accountNumber, '0404')) {
            throw new PaymentGatewayException('This bank account could not be found.');
        }

        $name = str_ends_with($accountNumber, '1111') ? 'SIMULATED OTHER PERSON' : Str::upper(Str::ascii(trim((string) auth()->user()?->name)) ?: 'DEMO ACCOUNT HOLDER');
        $this->log->write('SIMULATED account.request', ['endpoint' => 'GET /bank/resolve', 'body' => ['account_number' => $accountNumber, 'bank_code' => $bankCode]]);
        $this->log->write('SIMULATED account.response', ['http_status' => 200, 'body' => ['status' => true, 'message' => 'SIMULATED: Account number resolved.', 'data' => ['account_number' => $accountNumber, 'account_name' => $name]]]);

        return $name;
    }

    public function createRecipient(DesignerPayoutAccount $account): string
    {
        $code = 'SIM_RCP_'.$account->bank_code.'_'.$account->account_last_four;
        $this->log->write('SIMULATED recipient.request', ['endpoint' => 'POST /transferrecipient', 'body' => ['type' => 'nuban', 'name' => $account->account_name, 'account_number' => $account->account_number, 'bank_code' => $account->bank_code, 'currency' => 'NGN']]);
        $this->log->write('SIMULATED recipient.response', ['http_status' => 201, 'body' => ['status' => true, 'message' => 'SIMULATED: Transfer recipient created.', 'data' => ['recipient_code' => $code, 'active' => true]]]);

        return $code;
    }

    public function send(DesignerPayout $payout, string $recipientCode): TransferResult
    {
        $failed = $payout->account_last_four === '0000';
        $code = 'SIM_TRF_'.$payout->id;
        $this->log->write('SIMULATED transfer.request', ['endpoint' => 'POST /transfer', 'body' => ['source' => 'balance', 'amount' => $payout->amount_minor, 'recipient' => $recipientCode, 'reference' => $payout->reference, 'reason' => "Asonex {$payout->designerOrder->reference}"]]);
        $this->log->write('SIMULATED transfer.response', ['http_status' => $failed ? 400 : 200, 'body' => [
            'status' => ! $failed,
            'message' => $failed ? 'SIMULATED: The bank rejected this account.' : 'SIMULATED: Transfer successful. No money moved.',
            'data' => ['transfer_code' => $code, 'status' => $failed ? 'failed' : 'success', 'amount' => $payout->amount_minor, 'currency' => 'NGN', 'reference' => $payout->reference],
        ]]);

        return $failed
            ? new TransferResult(TransferStatus::Failed, message: 'Simulated failure: the bank rejected this account.')
            : new TransferResult(TransferStatus::Paid, $code, 'Simulated transfer. No money was moved.');
    }

    public function verify(DesignerPayout $payout): TransferResult
    {
        return $this->send($payout, '');
    }
}
