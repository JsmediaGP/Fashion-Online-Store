<?php

namespace App\Payments;

use App\Contracts\TransferGateway;
use App\Enums\TransferStatus;
use App\Exceptions\PaymentGatewayException;
use App\Models\DesignerPayout;
use App\Models\DesignerPayoutAccount;
use App\Services\PaymentLog;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PaystackTransferGateway implements TransferGateway
{
    public function __construct(private PaymentLog $log) {}

    public function resolveAccountName(string $bankCode, string $accountNumber, string $enteredName): string
    {
        $response = $this->request(fn (PendingRequest $client): Response => $client->get('/bank/resolve', ['account_number' => $accountNumber, 'bank_code' => $bankCode]));

        return $this->string($this->data($response, 'This bank account could not be found.'), 'account_name')
            ?? throw new PaymentGatewayException('The bank did not return a name for this account.');
    }

    public function createRecipient(DesignerPayoutAccount $account): string
    {
        $response = $this->request(fn (PendingRequest $client): Response => $client->post('/transferrecipient', [
            'type' => 'nuban',
            'name' => $account->account_name,
            'account_number' => $account->account_number,
            'bank_code' => $account->bank_code,
            'currency' => 'NGN',
        ]));

        return $this->string($this->data($response, 'Paystack could not save this bank account.'), 'recipient_code')
            ?? throw new PaymentGatewayException('Paystack returned an incomplete bank account response.');
    }

    public function send(DesignerPayout $payout, string $recipientCode): TransferResult
    {
        $body = [
            'source' => 'balance',
            'amount' => $payout->amount_minor,
            'recipient' => $recipientCode,
            'reference' => $payout->reference,
            'reason' => "Asonex {$payout->designerOrder->reference}",
        ];
        $this->log->write('transfer.request', ['endpoint' => 'POST /transfer', 'body' => $body]);
        $response = $this->request(fn (PendingRequest $client): Response => $client->post('/transfer', $body));

        if ($response->clientError()) {
            return new TransferResult(TransferStatus::Failed, message: $this->string((array) $response->json(), 'message') ?? 'Paystack rejected this transfer.');
        }

        return $this->result($this->data($response, 'Paystack could not confirm this transfer yet.'));
    }

    public function verify(DesignerPayout $payout): TransferResult
    {
        $response = $this->request(fn (PendingRequest $client): Response => $client->get('/transfer/verify/'.rawurlencode($payout->reference)));

        return $this->result($this->data($response, 'Paystack could not confirm this transfer yet.'));
    }

    /** @param array<string, mixed> $data */
    private function result(array $data): TransferResult
    {
        $status = match ($data['status'] ?? null) {
            'success' => TransferStatus::Paid,
            'failed', 'abandoned', 'blocked', 'rejected' => TransferStatus::Failed,
            'reversed' => TransferStatus::Reversed,
            default => TransferStatus::Processing,
        };

        return new TransferResult($status, $this->string($data, 'transfer_code'), $this->string($data, 'reason'));
    }

    /** @param callable(PendingRequest): Response $send */
    private function request(callable $send): Response
    {
        $secretKey = (string) config('services.paystack.secret_key');

        if ($secretKey === '') {
            throw new PaymentGatewayException('Paystack is not configured yet.');
        }

        try {
            $response = $send(Http::baseUrl((string) config('services.paystack.base_url'))->withToken($secretKey)->acceptJson()->asJson()->connectTimeout(3)->timeout(15));
        } catch (ConnectionException $exception) {
            $this->log->write('transfer.unreachable', ['message' => 'Paystack could not be reached.']);

            throw new PaymentGatewayException('Paystack could not be reached. Check the payout before trying again.', previous: $exception);
        }

        $this->log->write('transfer.response', ['endpoint' => (string) $response->effectiveUri()?->getPath(), 'http_status' => $response->status(), 'body' => (array) $response->json()]);

        return $response;
    }

    /** @return array<string, mixed> */
    private function data(Response $response, string $message): array
    {
        $data = $response->json('data');

        if (! $response->successful() || $response->json('status') !== true || ! is_array($data)) {
            Log::warning('Paystack transfer request was not confirmed.', ['http_status' => $response->status()]);

            throw new PaymentGatewayException($message);
        }

        return $data;
    }

    /** @param array<string, mixed> $data */
    private function string(array $data, string $key): ?string
    {
        return is_string($data[$key] ?? null) && $data[$key] !== '' ? $data[$key] : null;
    }
}
