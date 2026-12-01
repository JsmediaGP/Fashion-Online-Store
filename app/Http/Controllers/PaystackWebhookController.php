<?php

namespace App\Http\Controllers;

use App\Services\DesignerFinanceService;
use App\Services\PaymentService;
use App\Services\PaystackWebhookSignature;
use App\Services\RefundService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PaystackWebhookController extends Controller
{
    public function __invoke(
        Request $request,
        PaystackWebhookSignature $signature,
        PaymentService $payments,
        DesignerFinanceService $finance,
        RefundService $refunds,
    ): Response {
        if (! $signature->isValid($request)) {
            return response('Invalid signature', 401);
        }

        $payload = $request->json()->all();

        if (($payload['event'] ?? null) === 'charge.success' && is_array($payload['data'] ?? null)) {
            $payments->handleSuccessfulWebhook($payload['data']);
        }

        if (is_string($payload['event'] ?? null) && str_starts_with($payload['event'], 'transfer.') && is_array($payload['data'] ?? null)) {
            $finance->handleWebhook($payload['event'], $payload['data']);
        }

        if (is_string($payload['event'] ?? null) && str_starts_with($payload['event'], 'refund.') && is_array($payload['data'] ?? null)) {
            $refunds->handleWebhook($payload['event'], $payload['data']);
        }

        return response('OK');
    }
}
