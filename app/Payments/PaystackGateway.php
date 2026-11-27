<?php

namespace App\Payments;

use App\Contracts\PaymentGateway;
use App\Exceptions\PaymentGatewayException;
use App\Models\Order;
use App\Models\PaymentTransaction;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class PaystackGateway implements PaymentGateway
{
    public function initialize(Order $order, PaymentTransaction $payment): PaymentInitialization
    {
        if (! is_string($payment->payer_email) || $payment->payer_email === '') {
            throw new PaymentGatewayException('A valid payer email is required to start this payment.');
        }

        $payload = [
            'email' => $payment->payer_email,
            'amount' => $payment->amount_minor,
            'currency' => $payment->currency,
            'reference' => $payment->reference,
            'metadata' => [
                'order_number' => $order->order_number,
                'customer_id' => $order->user_id,
            ],
        ];
        $callbackUrl = $this->publicCallbackUrl();

        if ($callbackUrl !== null) {
            $payload['callback_url'] = $callbackUrl;
        }

        try {
            $response = $this->client(retry: false)->post('/transaction/initialize', $payload);
        } catch (Throwable $exception) {
            throw new PaymentGatewayException('Paystack could not be reached. Please try again.', previous: $exception);
        }

        $data = $this->successfulData($response, 'Paystack could not initialize this payment.');
        $authorizationUrl = $data['authorization_url'] ?? null;
        $accessCode = $data['access_code'] ?? null;
        $reference = $data['reference'] ?? null;

        if (! is_string($authorizationUrl) || ! is_string($accessCode) || ! is_string($reference)) {
            throw new PaymentGatewayException('Paystack returned an incomplete payment response. Please try again.');
        }

        return new PaymentInitialization($authorizationUrl, $accessCode, $reference);
    }

    public function verify(string $reference): PaymentVerification
    {
        try {
            $response = $this->client(retry: true)->get('/transaction/verify/'.rawurlencode($reference));
        } catch (Throwable $exception) {
            throw new PaymentGatewayException('Paystack could not verify this payment yet. Please try again.', previous: $exception);
        }

        $data = $this->successfulData($response, 'Paystack could not verify this payment.');
        $paidAt = is_string($data['paid_at'] ?? null)
            ? CarbonImmutable::parse($data['paid_at'])
            : null;

        return new PaymentVerification(
            reference: (string) ($data['reference'] ?? ''),
            status: (string) ($data['status'] ?? ''),
            amountMinor: (int) ($data['amount'] ?? 0),
            currency: (string) ($data['currency'] ?? ''),
            providerTransactionId: isset($data['id']) ? (int) $data['id'] : null,
            paidAt: $paidAt,
            gatewayResponse: is_string($data['gateway_response'] ?? null) ? $data['gateway_response'] : null,
        );
    }

    private function client(bool $retry): PendingRequest
    {
        $secretKey = (string) config('services.paystack.secret_key');

        if ($secretKey === '') {
            throw new PaymentGatewayException('Online payment is not configured yet.');
        }

        $request = Http::baseUrl((string) config('services.paystack.base_url'))
            ->withToken($secretKey)
            ->acceptJson()
            ->asJson()
            ->connectTimeout(3)
            ->timeout(10);

        return $retry ? $request->retry(2, 200, throw: false) : $request;
    }

    /** @return array<string, mixed> */
    private function successfulData(Response $response, string $message): array
    {
        $data = $response->json('data');

        if (! $response->successful() || $response->json('status') !== true || ! is_array($data)) {
            Log::warning('Paystack API request was rejected.', [
                'http_status' => $response->status(),
                'gateway_message' => is_string($response->json('message')) ? $response->json('message') : null,
            ]);

            throw new PaymentGatewayException($message);
        }

        return $data;
    }

    private function publicCallbackUrl(): ?string
    {
        $url = route('payments.paystack.callback');
        $scheme = parse_url($url, PHP_URL_SCHEME);
        $host = parse_url($url, PHP_URL_HOST);

        if ($scheme !== 'https' || ! is_string($host) || in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
            return null;
        }

        return $url;
    }
}
