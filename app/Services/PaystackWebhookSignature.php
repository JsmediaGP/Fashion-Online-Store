<?php

namespace App\Services;

use Illuminate\Http\Request;

class PaystackWebhookSignature
{
    public function isValid(Request $request): bool
    {
        $payload = $request->getContent();
        $modernHeader = $request->header('Paystack-Signature');
        $webhookSecret = (string) config('services.paystack.webhook_secret');

        if (is_string($modernHeader) && $modernHeader !== '' && $webhookSecret !== '') {
            return $this->validModernSignature($modernHeader, $payload, $webhookSecret);
        }

        $legacyHeader = $request->header('X-Paystack-Signature');
        $secretKey = (string) config('services.paystack.secret_key');

        if (! is_string($legacyHeader) || ! preg_match('/^[0-9a-f]{128}$/', $legacyHeader) || $secretKey === '') {
            return false;
        }

        return hash_equals(hash_hmac('sha512', $payload, $secretKey), $legacyHeader);
    }

    private function validModernSignature(string $header, string $payload, string $secret): bool
    {
        $timestamp = null;
        $signatures = [];

        foreach (explode(',', $header) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, null);

            if ($key === 't' && is_string($value) && ctype_digit($value)) {
                $timestamp = (int) $value;
            }

            if ($key === 'v1' && is_string($value)) {
                $signature = str_contains($value, ':') ? str($value)->after(':')->toString() : $value;

                if (preg_match('/^[0-9a-f]{128}$/', $signature)) {
                    $signatures[] = $signature;
                }
            }
        }

        if ($timestamp === null || abs(now()->getTimestamp() - $timestamp) > 300 || $signatures === []) {
            return false;
        }

        $expected = hash_hmac('sha512', $timestamp.'.'.$payload, $secret);

        return collect($signatures)->contains(
            fn (string $signature): bool => hash_equals($expected, $signature),
        );
    }
}
