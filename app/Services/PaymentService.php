<?php

namespace App\Services;

use App\Contracts\PaymentGateway;
use App\Enums\CustomRequestStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentTransactionStatus;
use App\Exceptions\PaymentGatewayException;
use App\Models\DesignerOrder;
use App\Models\Order;
use App\Models\OrderCancellationRequest;
use App\Models\PaymentTransaction;
use App\Notifications\DesignerOrderPaid;
use App\Notifications\PaymentConfirmed;
use App\Payments\PaymentVerification;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function __construct(
        private PaymentGateway $gateway,
        private OrderCancellationService $cancellations,
    ) {}

    public function start(Order $order, string $payerEmail): PaymentTransaction
    {
        /** @var PaymentTransaction $payment */
        $payment = Cache::lock('payment-initialization-order-'.$order->id, 30)->block(5, function () use ($order, $payerEmail): PaymentTransaction {
            $currentOrder = Order::query()->findOrFail($order->id);

            if ($currentOrder->payment_status === PaymentStatus::Paid) {
                throw ValidationException::withMessages(['payment' => 'This order has already been paid.']);
            }

            if ($currentOrder->status !== OrderStatus::AwaitingPayment) {
                throw ValidationException::withMessages([
                    'payment' => 'Accept every delivery quote before starting payment.',
                ]);
            }

            $payment = $currentOrder->paymentTransactions()
                ->whereIn('status', [PaymentTransactionStatus::Pending, PaymentTransactionStatus::Initialized])
                ->latest()
                ->first();

            if ($payment?->authorization_url) {
                return $payment;
            }

            $payment ??= $currentOrder->paymentTransactions()->create([
                'provider' => 'paystack',
                'reference' => $this->uniqueReference(),
                'status' => PaymentTransactionStatus::Pending,
                'amount_minor' => $currentOrder->total_minor,
                'currency' => $currentOrder->currency,
                'payer_email' => $payerEmail,
            ]);

            if ($payment->payer_email !== $payerEmail) {
                $payment->update(['payer_email' => $payerEmail]);
            }

            $currentOrder->update(['payment_status' => PaymentStatus::Pending]);

            try {
                $initialization = $this->gateway->initialize($currentOrder, $payment);

                if ($initialization->reference !== $payment->reference) {
                    throw new PaymentGatewayException('Paystack returned an unexpected payment reference.');
                }

                $payment->update([
                    'status' => PaymentTransactionStatus::Initialized,
                    'authorization_url' => $initialization->authorizationUrl,
                    'access_code' => $initialization->accessCode,
                    'initialized_at' => now(),
                    'failure_message' => null,
                ]);
            } catch (PaymentGatewayException $exception) {
                $payment->update([
                    'status' => PaymentTransactionStatus::Failed,
                    'failure_message' => $exception->getMessage(),
                    'verified_at' => now(),
                ]);
                $currentOrder->update(['payment_status' => PaymentStatus::Failed]);

                throw $exception;
            }

            return $payment->refresh();
        });

        return $payment;
    }

    public function verify(PaymentTransaction $payment): PaymentTransaction
    {
        return $this->recordVerification($payment, $this->gateway->verify($payment->reference));
    }

    /** @param array<string, mixed> $data */
    public function handleSuccessfulWebhook(array $data): void
    {
        $reference = $data['reference'] ?? null;

        if (! is_string($reference) || $reference === '') {
            return;
        }

        $payment = PaymentTransaction::query()->where('reference', $reference)->first();

        if (! $payment) {
            return;
        }

        $paidAt = is_string($data['paid_at'] ?? null)
            ? CarbonImmutable::parse($data['paid_at'])
            : null;

        $this->recordVerification($payment, new PaymentVerification(
            reference: $reference,
            status: (string) ($data['status'] ?? ''),
            amountMinor: (int) ($data['amount'] ?? 0),
            currency: (string) ($data['currency'] ?? ''),
            providerTransactionId: isset($data['id']) ? (int) $data['id'] : null,
            paidAt: $paidAt,
            gatewayResponse: is_string($data['gateway_response'] ?? null) ? $data['gateway_response'] : null,
        ));
    }

    private function recordVerification(PaymentTransaction $payment, PaymentVerification $verification): PaymentTransaction
    {
        $refundCases = [];
        $wasConfirmed = false;

        $recordedPayment = DB::transaction(function () use ($payment, $verification, &$refundCases, &$wasConfirmed): PaymentTransaction {
            $lockedPayment = PaymentTransaction::query()->lockForUpdate()->findOrFail($payment->id);
            $order = Order::query()->lockForUpdate()->findOrFail($lockedPayment->order_id);

            if ($verification->reference !== $lockedPayment->reference) {
                return $this->rejectVerification($lockedPayment, $order, 'Payment reference mismatch.');
            }

            if ($verification->amountMinor !== $lockedPayment->amount_minor || strtoupper($verification->currency) !== $lockedPayment->currency) {
                return $this->rejectVerification($lockedPayment, $order, 'Payment amount or currency did not match this order.');
            }

            $transactionStatus = $this->transactionStatus($verification->status);
            $lockedPayment->update([
                'status' => $transactionStatus,
                'provider_transaction_id' => $verification->providerTransactionId,
                'gateway_response' => $verification->gatewayResponse,
                'paid_at' => $transactionStatus === PaymentTransactionStatus::Successful ? ($verification->paidAt?->setTimezone((string) config('app.timezone')) ?? now()) : null,
                'verified_at' => now(),
                'failure_message' => $transactionStatus === PaymentTransactionStatus::Failed ? ($verification->gatewayResponse ?? 'Payment failed.') : null,
            ]);

            if ($transactionStatus === PaymentTransactionStatus::Successful) {
                $wasConfirmed = ! $this->isSettled($order);
                $refundCases = $this->confirmOrder($order, $lockedPayment);
            } elseif (! $this->isSettled($order)) {
                $order->update([
                    'payment_status' => $transactionStatus === PaymentTransactionStatus::Pending
                        ? PaymentStatus::Pending
                        : PaymentStatus::Failed,
                ]);
            }

            return $lockedPayment->refresh();
        });

        $this->cancellations->notifyUnexpectedPayment($refundCases);

        if ($wasConfirmed) {
            $this->notifyPaymentConfirmed($recordedPayment);
        }

        return $recordedPayment;
    }

    /** @return list<OrderCancellationRequest> */
    private function confirmOrder(Order $order, PaymentTransaction $payment): array
    {
        if ($this->isSettled($order)) {
            if (! $order->paymentTransactions()
                ->whereKeyNot($payment->id)
                ->where('status', PaymentTransactionStatus::Successful)
                ->exists()) {
                return [];
            }

            Log::critical('A duplicate successful payment was recorded for an order.', [
                'order_id' => $order->id,
                'payment_id' => $payment->id,
            ]);

            return [];
        }

        $order->update([
            'payment_status' => PaymentStatus::Paid,
            'status' => $order->status === OrderStatus::AwaitingPayment ? OrderStatus::Confirmed : $order->status,
        ]);

        $order->designerOrders()
            ->where('status', OrderStatus::AwaitingPayment)
            ->update([
                'status' => OrderStatus::Confirmed,
                'confirmed_at' => now(),
                'updated_at' => now(),
            ]);

        $order->designerOrders()
            ->whereNot('status', OrderStatus::Cancelled)
            ->with('customRequest')
            ->get()
            ->each(function (DesignerOrder $designerOrder): void {
                $designerOrder->customRequest?->update(['status' => CustomRequestStatus::Confirmed]);
            });

        return $this->cancellations->openRefundsForCancelledItems($order, $payment);
    }

    private function isSettled(Order $order): bool
    {
        return in_array($order->payment_status, [PaymentStatus::Paid, PaymentStatus::Refunded], true);
    }

    private function notifyPaymentConfirmed(PaymentTransaction $payment): void
    {
        $order = $payment->order()->with(['user', 'designerOrders.designerProfile.user'])->firstOrFail();
        $confirmedOrders = $order->designerOrders->where('status', OrderStatus::Confirmed);

        if ($confirmedOrders->isEmpty()) {
            return;
        }

        $order->user?->notify(new PaymentConfirmed($order->order_number, '₦'.number_format($payment->amount_minor / 100, 2)));
        $confirmedOrders->each(fn (DesignerOrder $designerOrder) => $designerOrder->designerProfile?->user?->notify(new DesignerOrderPaid($designerOrder->reference, $designerOrder->formattedTotal())));
    }

    private function rejectVerification(PaymentTransaction $payment, Order $order, string $message): PaymentTransaction
    {
        $payment->update([
            'status' => PaymentTransactionStatus::Failed,
            'failure_message' => $message,
            'verified_at' => now(),
        ]);

        if (! $this->isSettled($order)) {
            $order->update(['payment_status' => PaymentStatus::Failed]);
        }

        return $payment->refresh();
    }

    private function transactionStatus(string $status): PaymentTransactionStatus
    {
        return match ($status) {
            'success' => PaymentTransactionStatus::Successful,
            'failed', 'reversed' => PaymentTransactionStatus::Failed,
            'abandoned' => PaymentTransactionStatus::Abandoned,
            default => PaymentTransactionStatus::Pending,
        };
    }

    private function uniqueReference(): string
    {
        do {
            $reference = 'FH-PAY-'.Str::upper(Str::random(20));
        } while (PaymentTransaction::query()->where('reference', $reference)->exists());

        return $reference;
    }
}
