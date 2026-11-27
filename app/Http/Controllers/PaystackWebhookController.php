<?php

namespace App\Http\Controllers;

use App\Services\PaymentService;
use App\Services\PaystackWebhookSignature;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PaystackWebhookController extends Controller
{
    public function __invoke(
        Request $request,
        PaystackWebhookSignature $signature,
        PaymentService $payments,
    ): Response {
        if (! $signature->isValid($request)) {
            return response('Invalid signature', 401);
        }

        $payload = $request->json()->all();

        if (($payload['event'] ?? null) === 'charge.success' && is_array($payload['data'] ?? null)) {
            $payments->handleSuccessfulWebhook($payload['data']);
        }

        return response('OK');
    }
}
