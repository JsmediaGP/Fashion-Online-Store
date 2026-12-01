<?php

namespace App\Payments;

use App\Contracts\RefundGateway;
use App\Enums\RefundStatus;
use App\Models\Refund;
use App\Services\PaymentLog;
use RuntimeException;

/**
 * Development stand-in that moves no money and logs a response shaped like the provider's.
 */
class SimulatedRefundGateway implements RefundGateway
{
    public function __construct(private PaymentLog $log)
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Simulated refunds cannot be used in production.');
        }
    }

    public function send(Refund $refund): RefundResult
    {
        $request = ['transaction' => $refund->payment->reference, 'amount' => $refund->amount_minor, 'merchant_note' => $refund->reference];
        $this->log->write('SIMULATED refund.request', ['endpoint' => 'POST /refund', 'body' => $request]);
        $response = [
            'status' => true,
            'message' => 'SIMULATED: Refund has been processed. No money moved.',
            'data' => ['id' => 'SIM_RFD_'.$refund->id, 'status' => 'processed', 'amount' => $refund->amount_minor, 'currency' => 'NGN', 'transaction_reference' => $refund->payment->reference, 'merchant_note' => $refund->reference],
        ];
        $this->log->write('SIMULATED refund.response', ['http_status' => 200, 'body' => $response]);

        return new RefundResult(RefundStatus::Completed, 'SIM_RFD_'.$refund->id, 'Simulated refund. No money was moved.');
    }

    public function verify(Refund $refund): RefundResult
    {
        return $this->send($refund);
    }
}
