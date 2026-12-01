<?php

namespace App\Payments;

use App\Contracts\RefundGateway;
use App\Enums\RefundStatus;
use App\Exceptions\PaymentGatewayException;
use App\Models\Refund;
use App\Services\PaymentLog;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class PaystackRefundGateway implements RefundGateway
{
    public function __construct(private PaymentLog $log) {}

    public function send(Refund $refund): RefundResult
    {
        $body = ['transaction' => $refund->payment->reference, 'amount' => $refund->amount_minor, 'merchant_note' => $refund->reference];
        $this->log->write('refund.request', ['endpoint' => 'POST /refund', 'body' => $body]);
        $response = $this->request(fn (PendingRequest $client): Response => $client->post('/refund', $body));

        if ($response->clientError()) {
            $message = $response->json('message');

            return new RefundResult(RefundStatus::Failed, message: is_string($message) ? $message : 'Paystack rejected this refund.');
        }

        return $this->result($response);
    }

    public function verify(Refund $refund): RefundResult
    {
        if ($refund->provider_reference === null) {
            throw new PaymentGatewayException('Paystack did not confirm this refund. Check it in the Paystack dashboard.');
        }

        return $this->result($this->request(fn (PendingRequest $client): Response => $client->get('/refund/'.rawurlencode($refund->provider_reference))));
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
            $this->log->write('refund.unreachable', ['message' => 'Paystack could not be reached.']);

            throw new PaymentGatewayException('Paystack could not be reached. Check the refund before trying again.', previous: $exception);
        }

        $this->log->write('refund.response', ['http_status' => $response->status(), 'body' => (array) $response->json()]);

        return $response;
    }

    private function result(Response $response): RefundResult
    {
        $data = $response->json('data');

        if (! $response->successful() || $response->json('status') !== true || ! is_array($data)) {
            throw new PaymentGatewayException('Paystack could not confirm this refund yet.');
        }

        $id = $data['id'] ?? null;

        return new RefundResult(match ($data['status'] ?? null) {
            'processed' => RefundStatus::Completed,
            'failed' => RefundStatus::Failed,
            default => RefundStatus::Processing,
        }, is_scalar($id) ? (string) $id : null);
    }
}
