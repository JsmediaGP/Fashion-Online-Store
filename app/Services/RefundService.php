<?php

namespace App\Services;

use App\Contracts\RefundGateway;
use App\Enums\CancellationRequestStatus;
use App\Enums\IssueRemedy;
use App\Enums\IssueStatus;
use App\Enums\PaymentTransactionStatus;
use App\Enums\RefundStatus;
use App\Exceptions\PaymentGatewayException;
use App\Models\Order;
use App\Models\OrderCancellationRequest;
use App\Models\OrderIssue;
use App\Models\PaymentTransaction;
use App\Models\Refund;
use App\Models\User;
use App\Payments\RefundResult;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RefundService
{
    public function __construct(
        private RefundGateway $gateway,
        private OrderCancellationService $cancellations,
        private OrderIssueService $issues,
        private AuditLogger $audit,
        private PaymentLog $log,
    ) {}

    /**
     * Send what a customer is owed back through their original payment.
     */
    public function send(OrderCancellationRequest|OrderIssue $case, User $administrator): Refund
    {
        Gate::forUser($administrator)->authorize('record-refunds');

        $refund = DB::transaction(function () use ($case, $administrator): Refund {
            $order = Order::query()->lockForUpdate()->findOrFail($case->order_id);
            $lockedCase = $case instanceof OrderIssue
                ? OrderIssue::query()->lockForUpdate()->findOrFail($case->id)
                : OrderCancellationRequest::query()->lockForUpdate()->findOrFail($case->id);
            $this->ensureRefundDue($lockedCase);

            if ($this->query($lockedCase)->whereIn('status', [RefundStatus::Processing, RefundStatus::Completed])->exists()) {
                throw ValidationException::withMessages(['refund' => 'A refund for this case has already been started.']);
            }

            $payment = $order->paymentTransactions()
                ->where('status', PaymentTransactionStatus::Successful)
                ->get()
                ->sortByDesc(fn (PaymentTransaction $payment): int => $this->remaining($payment))
                ->first();
            $due = $this->due($lockedCase);
            $amount = min($due, $payment === null ? 0 : $this->remaining($payment));

            if ($payment === null || $amount <= 0) {
                throw ValidationException::withMessages(['refund' => 'There is no remaining payment to refund. Send a bank transfer and record it.']);
            }

            $refund = Refund::query()->create([
                'reference' => 'asx-ref-'.Str::lower(Str::random(20)),
                'refundable_type' => $lockedCase->getMorphClass(),
                'refundable_id' => $lockedCase->getKey(),
                'order_id' => $order->id,
                'payment_transaction_id' => $payment->id,
                'initiated_by_user_id' => $administrator->id,
                'status' => RefundStatus::Processing,
                'amount_minor' => $amount,
                'bank_transfer_minor' => $due - $amount,
            ]);
            $this->audit->record($administrator, 'refund.started', $refund, ['reference' => $refund->reference, 'amount_minor' => $amount]);

            return $refund;
        });

        try {
            return $this->apply($refund, $this->gateway->send($refund));
        } catch (PaymentGatewayException $exception) {
            $refund->update(['note' => $exception->getMessage()]);

            return $refund;
        }
    }

    public function check(Refund $refund): Refund
    {
        if ($refund->status !== RefundStatus::Processing) {
            throw ValidationException::withMessages(['refund' => 'This refund is not being processed.']);
        }

        try {
            return $this->apply($refund, $this->gateway->verify($refund));
        } catch (PaymentGatewayException $exception) {
            throw ValidationException::withMessages(['refund' => $exception->getMessage()]);
        }
    }

    /** @param array<string, mixed> $data */
    public function handleWebhook(string $event, array $data): void
    {
        $status = match ($event) {
            'refund.processed' => RefundStatus::Completed,
            'refund.failed' => RefundStatus::Failed,
            default => null,
        };
        $providerReference = $data['id'] ?? null;
        $refund = $status === null || ! is_scalar($providerReference)
            ? null
            : Refund::query()->where('provider_reference', (string) $providerReference)->first();

        if ($status === null || $refund === null || (int) ($data['amount'] ?? 0) !== $refund->amount_minor) {
            return;
        }

        $this->apply($refund, new RefundResult($status, (string) $providerReference));
    }

    private function apply(Refund $refund, RefundResult $result): Refund
    {
        DB::transaction(function () use ($refund, $result): void {
            $lockedRefund = Refund::query()->lockForUpdate()->findOrFail($refund->id);

            if ($lockedRefund->status !== RefundStatus::Processing) {
                return;
            }

            $lockedRefund->update([
                'status' => $result->status,
                'provider_reference' => $result->providerReference ?? $lockedRefund->provider_reference,
                'note' => $result->message,
                'completed_at' => $result->status === RefundStatus::Completed ? now() : null,
            ]);

            if ($result->status === RefundStatus::Processing) {
                return;
            }

            $this->audit->record($lockedRefund->initiatedBy, "refund.{$result->status->value}", $lockedRefund, ['reference' => $lockedRefund->reference, 'amount_minor' => $lockedRefund->amount_minor]);

            if ($result->status === RefundStatus::Completed) {
                $this->closeCase($lockedRefund);
            }
        });

        $refund->refresh();
        $this->log->write('refund.result', [
            'refund' => $refund->reference,
            'status' => $refund->status->value,
            'order' => $refund->order->order_number,
            'refunded' => $this->log->naira($refund->amount_minor),
            'left_on_payment' => $this->log->naira($this->remaining($refund->payment)),
            'bank_transfer_needed' => $this->log->naira($refund->bank_transfer_minor),
        ]);

        return $refund;
    }

    private function closeCase(Refund $refund): void
    {
        $administrator = $refund->initiatedBy ?? throw ValidationException::withMessages(['refund' => 'The administrator who started this refund no longer exists.']);
        $case = $refund->refundable;
        $reference = $refund->provider_reference ?? $refund->reference;

        if ($case instanceof OrderIssue) {
            $this->issues->recordRefund($case, $administrator, $reference);
        } elseif ($case instanceof OrderCancellationRequest) {
            $this->cancellations->review($case, $administrator, 'mark_refunded', ['refund_reference' => $reference]);
        }
    }

    private function ensureRefundDue(OrderCancellationRequest|OrderIssue $case): void
    {
        $isDue = $case instanceof OrderIssue
            ? $case->status === IssueStatus::RefundPending
            : $case->status === CancellationRequestStatus::RefundPending;

        if (! $isDue) {
            throw ValidationException::withMessages(['refund' => 'This case is not waiting for a refund.']);
        }
    }

    private function due(OrderCancellationRequest|OrderIssue $case): int
    {
        return $case instanceof OrderIssue
            ? $case->amountDueMinor()
            : (int) $case->refund_amount_minor + (int) $case->platform_fee_refund_minor;
    }

    /**
     * Get what can still be returned through a payment, including refunds recorded by hand.
     */
    private function remaining(PaymentTransaction $payment): int
    {
        $sent = (int) Refund::query()
            ->where('payment_transaction_id', $payment->id)
            ->whereIn('status', [RefundStatus::Processing, RefundStatus::Completed])
            ->sum('amount_minor');
        $order = $payment->order;
        $recordedByHand = (int) $order->cancellationRequests()
            ->where('status', CancellationRequestStatus::Refunded)
            ->whereDoesntHave('refunds', fn ($query) => $query->where('status', RefundStatus::Completed))
            ->sum(DB::raw('coalesce(refund_amount_minor, 0) + platform_fee_refund_minor'))
            + (int) $order->issues()
                ->whereNotNull('refunded_at')
                ->where('remedy', IssueRemedy::Refund)
                ->whereDoesntHave('refunds', fn ($query) => $query->where('status', RefundStatus::Completed))
                ->sum(DB::raw('coalesce(refund_amount_minor, 0) + platform_fee_refund_minor'));

        return max(0, $payment->amount_minor - $sent - $recordedByHand);
    }

    /** @return Builder<Refund> */
    private function query(OrderCancellationRequest|OrderIssue $case): Builder
    {
        return Refund::query()->where('refundable_type', $case->getMorphClass())->where('refundable_id', $case->getKey());
    }
}
