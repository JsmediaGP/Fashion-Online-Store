<?php

namespace App\Services;

use App\Enums\CancellationEligibility;
use App\Enums\CancellationRequester;
use App\Enums\CancellationRequestStatus;
use App\Enums\CustomRequestStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentTransactionStatus;
use App\Enums\RefundStatus;
use App\Enums\UserRole;
use App\Models\DesignerOrder;
use App\Models\Order;
use App\Models\OrderCancellationRequest;
use App\Models\OrderItem;
use App\Models\PaymentTransaction;
use App\Models\ProductVariant;
use App\Models\User;
use App\Notifications\CustomRequestUpdated;
use App\Notifications\UnpaidOrderCancelled;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Throwable;

class OrderCancellationService
{
    public function __construct(
        public DesignerOrderWorkflow $orderWorkflow,
        private AuditLogger $audit,
        private PlatformFee $platformFee,
        private DesignerFinanceService $finance,
    ) {}

    public function requestByCustomer(DesignerOrder $designerOrder, User $customer, string $reason): OrderCancellationRequest
    {
        $cancellationRequest = DB::transaction(function () use ($designerOrder, $customer, $reason): OrderCancellationRequest {
            $lockedDesignerOrder = DesignerOrder::query()->lockForUpdate()->findOrFail($designerOrder->id);
            $order = Order::query()->lockForUpdate()->findOrFail($lockedDesignerOrder->order_id);

            if ($order->user_id !== $customer->id) {
                abort(404);
            }

            $this->ensureNoOpenRequest($lockedDesignerOrder);

            if ($order->payment_status !== PaymentStatus::Paid) {
                if (! in_array($lockedDesignerOrder->status, [OrderStatus::AwaitingDeliveryQuote, OrderStatus::AwaitingPayment], true)) {
                    throw ValidationException::withMessages(['cancellation' => 'This order can no longer be cancelled before payment.']);
                }

                $record = $this->createRequest($lockedDesignerOrder, $customer, CancellationRequester::Customer, CancellationRequestStatus::CancelledNoRefund, CancellationEligibility::NoPayment, $reason, 0);
                $record->update([
                    'reviewed_by_user_id' => $customer->id,
                    'resolved_by_user_id' => $customer->id,
                    'reviewed_at' => now(),
                    'resolved_at' => now(),
                ]);
                $this->cancelDesignerOrder($lockedDesignerOrder, $reason);

                return $record->refresh();
            }

            $eligibility = match ($lockedDesignerOrder->status) {
                OrderStatus::Confirmed => CancellationEligibility::FullRefund,
                OrderStatus::Processing => CancellationEligibility::ManualReview,
                default => throw ValidationException::withMessages([
                    'cancellation' => 'This order has progressed too far for cancellation. Please contact support for a dispute or alteration request.',
                ]),
            };

            return $this->createRequest(
                $lockedDesignerOrder,
                $customer,
                CancellationRequester::Customer,
                CancellationRequestStatus::PendingReview,
                $eligibility,
                $reason,
                $eligibility === CancellationEligibility::FullRefund ? $lockedDesignerOrder->total_minor : null,
            );
        });

        $this->notifyNewRequest($cancellationRequest);

        return $cancellationRequest;
    }

    public function cancelByDesigner(DesignerOrder $designerOrder, User $designer, string $reason): OrderCancellationRequest
    {
        $cancellationRequest = DB::transaction(function () use ($designerOrder, $designer, $reason): OrderCancellationRequest {
            $lockedDesignerOrder = DesignerOrder::query()->lockForUpdate()->findOrFail($designerOrder->id);
            $order = Order::query()->lockForUpdate()->findOrFail($lockedDesignerOrder->order_id);

            if ($lockedDesignerOrder->designerProfile?->user_id !== $designer->id) {
                abort(404);
            }
            if ($order->payment_status !== PaymentStatus::Paid || ! in_array($lockedDesignerOrder->status, [OrderStatus::Confirmed, OrderStatus::Processing], true)) {
                throw ValidationException::withMessages(['cancellation' => 'This order cannot be cancelled from its current state.']);
            }

            $this->ensureNoOpenRequest($lockedDesignerOrder);
            $record = $this->createRequest($lockedDesignerOrder, $designer, CancellationRequester::Designer, CancellationRequestStatus::RefundPending, CancellationEligibility::FullRefund, $reason, $lockedDesignerOrder->total_minor);
            $feeRefund = $this->platformFee->shareFor($lockedDesignerOrder);
            $record->update([
                'platform_fee_refund_minor' => $feeRefund,
                'reviewed_by_user_id' => $designer->id,
                'reviewed_at' => now(),
            ]);
            $this->cancelDesignerOrder($lockedDesignerOrder, $reason);
            $this->settleCancelled($lockedDesignerOrder, $lockedDesignerOrder->total_minor + $feeRefund);

            return $record->refresh();
        });

        $this->notifyNewRequest($cancellationRequest);

        return $cancellationRequest;
    }

    /**
     * Cancel a shipped order that Asonex found was never delivered. The customer gets everything back,
     * and the designer owes what they were paid plus the platform fee.
     */
    public function cancelUndelivered(DesignerOrder $designerOrder, User $staff, string $reason): OrderCancellationRequest
    {
        Gate::forUser($staff)->authorize('resolve-delivery-disputes');

        $cancellationRequest = DB::transaction(function () use ($designerOrder, $staff, $reason): OrderCancellationRequest {
            $lockedDesignerOrder = DesignerOrder::query()->lockForUpdate()->findOrFail($designerOrder->id);
            $order = Order::query()->lockForUpdate()->findOrFail($lockedDesignerOrder->order_id);

            if ($order->payment_status !== PaymentStatus::Paid || $lockedDesignerOrder->status !== OrderStatus::Shipped) {
                throw ValidationException::withMessages(['delivery' => 'Only a paid order that is still on its way can be cancelled as undelivered.']);
            }

            $this->ensureNoOpenRequest($lockedDesignerOrder);
            $record = $this->createRequest($lockedDesignerOrder, $staff, CancellationRequester::Administrator, CancellationRequestStatus::RefundPending, CancellationEligibility::FullRefund, $reason, $lockedDesignerOrder->total_minor);
            $feeRefund = $this->platformFee->shareFor($lockedDesignerOrder);
            $record->update([
                'platform_fee_refund_minor' => $feeRefund,
                'reviewed_by_user_id' => $staff->id,
                'reviewed_at' => now(),
            ]);
            $this->cancelDesignerOrder($lockedDesignerOrder, $reason, returnStock: false);
            $this->settleCancelled($lockedDesignerOrder, $lockedDesignerOrder->total_minor + $feeRefund);
            $this->audit->record($staff, 'cancellation.undelivered', $record, ['designer_order' => $lockedDesignerOrder->reference, 'refund_amount_minor' => $record->refund_amount_minor]);

            return $record->refresh();
        });

        $this->notifyAdministrators($cancellationRequest->load('order.user', 'designerOrder.designerProfile.user'));

        return $cancellationRequest;
    }

    /** @param array{refund_amount_minor?: int|null, resolution_note?: string|null, refund_reference?: string|null} $data */
    public function review(OrderCancellationRequest $cancellationRequest, User $administrator, string $action, array $data): OrderCancellationRequest
    {
        $reviewedRequest = DB::transaction(function () use ($cancellationRequest, $administrator, $action, $data): OrderCancellationRequest {
            $record = OrderCancellationRequest::query()->lockForUpdate()->findOrFail($cancellationRequest->id);
            $designerOrder = DesignerOrder::query()->lockForUpdate()->findOrFail($record->designer_order_id);
            $order = Order::query()->lockForUpdate()->findOrFail($record->order_id);

            if ($action === 'mark_refunded') {
                Gate::forUser($administrator)->authorize('record-refunds');

                if ($record->status !== CancellationRequestStatus::RefundPending) {
                    throw ValidationException::withMessages(['action' => 'Only an approved refund can be marked as refunded.']);
                }

                if ($record->refunds()->where('status', RefundStatus::Processing)->exists()) {
                    throw ValidationException::withMessages(['action' => 'A refund for this case is already being processed.']);
                }

                $record->update([
                    'status' => CancellationRequestStatus::Refunded,
                    'refund_reference' => $data['refund_reference'] ?? null,
                    'resolution_note' => $this->nullableTrim($data['resolution_note'] ?? null) ?? $record->resolution_note,
                    'resolved_by_user_id' => $administrator->id,
                    'resolved_at' => now(),
                ]);
                $order->refreshRefundStatus();
                $this->audit->record($administrator, 'cancellation.refunded', $record, ['designer_order' => $designerOrder->reference, 'refund_amount_minor' => $record->refund_amount_minor, 'refund_reference' => $record->refund_reference]);

                return $record->refresh();
            }

            if ($record->status !== CancellationRequestStatus::PendingReview) {
                throw ValidationException::withMessages(['action' => 'This cancellation request has already been reviewed.']);
            }

            if ($action === 'reject') {
                $record->update([
                    'status' => CancellationRequestStatus::Rejected,
                    'resolution_note' => $this->nullableTrim($data['resolution_note'] ?? null),
                    'reviewed_by_user_id' => $administrator->id,
                    'resolved_by_user_id' => $administrator->id,
                    'reviewed_at' => now(),
                    'resolved_at' => now(),
                ]);
                $this->audit->record($administrator, 'cancellation.rejected', $record, ['designer_order' => $designerOrder->reference, 'note' => $record->resolution_note]);

                return $record->refresh();
            }

            if (! in_array($designerOrder->status, [OrderStatus::Confirmed, OrderStatus::Processing], true)) {
                throw ValidationException::withMessages(['action' => 'This order has already moved past cancellation. Reject the request instead.']);
            }

            $refundAmount = match ($record->eligibility) {
                CancellationEligibility::NoPayment => 0,
                CancellationEligibility::FullRefund => $designerOrder->total_minor,
                CancellationEligibility::ManualReview => $data['refund_amount_minor'] ?? throw ValidationException::withMessages([
                    'refund_amount' => 'Enter the approved refund amount for a manual review.',
                ]),
            };

            if ($refundAmount < 0 || $refundAmount > $designerOrder->total_minor) {
                throw ValidationException::withMessages(['refund_amount' => 'The refund cannot exceed this designer order total.']);
            }

            $status = $refundAmount > 0 ? CancellationRequestStatus::RefundPending : CancellationRequestStatus::CancelledNoRefund;
            $attributes = [
                'status' => $status,
                'refund_amount_minor' => $refundAmount,
                'platform_fee_refund_minor' => $record->eligibility === CancellationEligibility::FullRefund ? $this->platformFee->shareFor($designerOrder) : 0,
                'resolution_note' => $this->nullableTrim($data['resolution_note'] ?? null),
                'reviewed_by_user_id' => $administrator->id,
                'reviewed_at' => now(),
            ];
            if ($status === CancellationRequestStatus::CancelledNoRefund) {
                $attributes['resolved_by_user_id'] = $administrator->id;
                $attributes['resolved_at'] = now();
            }
            $record->update($attributes);
            $this->cancelDesignerOrder($designerOrder, $record->reason);
            $this->settleCancelled($designerOrder, $refundAmount);
            $this->audit->record($administrator, 'cancellation.approved', $record, ['designer_order' => $designerOrder->reference, 'refund_amount_minor' => $refundAmount, 'note' => $record->resolution_note]);

            return $record->refresh();
        });

        $this->notifyReviewOutcome($reviewedRequest);

        return $reviewedRequest;
    }

    /**
     * Cancel an unpaid order that has outlived its payment window.
     */
    public function cancelExpired(Order $order): bool
    {
        $reason = $order->status === OrderStatus::AwaitingDeliveryQuote
            ? 'Delivery was not agreed in time, so the reserved items were released.'
            : 'Payment was not completed in time, so the reserved items were released.';

        $cancelledOrders = DB::transaction(function () use ($order, $reason): array {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($lockedOrder->status !== $order->status || ! in_array($lockedOrder->payment_status, [PaymentStatus::Pending, PaymentStatus::Failed], true)) {
                return [];
            }

            $cancelled = [];
            $openOrders = $lockedOrder->designerOrders()
                ->whereIn('status', [OrderStatus::AwaitingDeliveryQuote, OrderStatus::AwaitingPayment])
                ->lockForUpdate()
                ->get();

            foreach ($openOrders as $designerOrder) {
                $record = $this->createRequest($designerOrder, null, CancellationRequester::System, CancellationRequestStatus::CancelledNoRefund, CancellationEligibility::NoPayment, $reason, 0);
                $record->update(['reviewed_at' => now(), 'resolved_at' => now()]);
                $this->cancelDesignerOrder($designerOrder, $reason);
                $cancelled[] = $designerOrder;
            }

            return $cancelled;
        });

        if ($cancelledOrders === []) {
            return false;
        }

        foreach ($cancelledOrders as $designerOrder) {
            $designerOrder->designerProfile?->user?->notify(new CustomRequestUpdated('Unpaid order cancelled', "{$designerOrder->reference} was cancelled. {$reason}", route('designer.orders.show', $designerOrder->reference)));
        }

        try {
            $order->user?->notify(new UnpaidOrderCancelled($order->order_number, $reason));
        } catch (Throwable $exception) {
            report($exception);
        }

        return true;
    }

    /**
     * Open refund cases when a payment covers designer orders that were already cancelled.
     *
     * @return list<OrderCancellationRequest>
     */
    public function openRefundsForCancelledItems(Order $order, PaymentTransaction $payment): array
    {
        $designerOrders = $order->designerOrders()->get();
        $activeOrders = $designerOrders->reject(fn (DesignerOrder $designerOrder): bool => $designerOrder->status === OrderStatus::Cancelled);
        $surplus = $payment->amount_minor
            - (int) $activeOrders->sum('total_minor')
            - ($activeOrders->isEmpty() ? 0 : $order->platform_fee_minor);
        $cases = [];

        foreach ($designerOrders->where('status', OrderStatus::Cancelled) as $designerOrder) {
            $refundAmount = min($surplus, $designerOrder->total_minor);

            if ($refundAmount <= 0) {
                continue;
            }

            $cases[] = $this->createRequest($designerOrder, null, CancellationRequester::System, CancellationRequestStatus::RefundPending, CancellationEligibility::FullRefund, 'Payment was received after this order had been cancelled.', $refundAmount);
            $surplus -= $refundAmount;
        }

        if ($cases !== [] && $surplus > 0) {
            $cases[array_key_last($cases)]->update(['platform_fee_refund_minor' => $surplus]);
        }

        return $cases;
    }

    /** @param list<OrderCancellationRequest> $cases */
    public function notifyUnexpectedPayment(array $cases): void
    {
        foreach ($cases as $case) {
            $case->loadMissing(['order.user', 'designerOrder']);
            $case->order->user?->notify(new CustomRequestUpdated('Refund being arranged', "We received payment for {$case->designerOrder->reference} after it was cancelled. A refund of {$case->formattedRefundAmount()} is being arranged.", route('account.orders.show', $case->order->order_number)));
            $this->notifyAdministrators($case);
        }
    }

    private function ensureNoOpenRequest(DesignerOrder $designerOrder): void
    {
        $exists = $designerOrder->cancellationRequests()
            ->whereIn('status', [CancellationRequestStatus::PendingReview, CancellationRequestStatus::RefundPending])
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages(['cancellation' => 'A cancellation or refund request is already open for this order.']);
        }
    }

    private function createRequest(DesignerOrder $designerOrder, ?User $requestedBy, CancellationRequester $requester, CancellationRequestStatus $status, CancellationEligibility $eligibility, string $reason, ?int $refundAmountMinor): OrderCancellationRequest
    {
        $record = $designerOrder->cancellationRequests()->create([
            'order_id' => $designerOrder->order_id,
            'requested_by_user_id' => $requestedBy?->id,
            'requester' => $requester,
            'status' => $status,
            'eligibility' => $eligibility,
            'reason' => trim($reason),
            'refund_amount_minor' => $refundAmountMinor,
        ]);
        $this->audit->record($requestedBy, 'cancellation.requested', $record, [
            'designer_order' => $designerOrder->reference,
            'requester' => $requester->value,
            'status' => $status->value,
            'refund_amount_minor' => $refundAmountMinor,
        ]);

        return $record;
    }

    private function cancelDesignerOrder(DesignerOrder $designerOrder, string $reason, bool $returnStock = true): void
    {
        if ($returnStock) {
            $this->returnStock($designerOrder);
        }

        $designerOrder->update([
            'status' => OrderStatus::Cancelled,
            'cancellation_reason' => trim($reason),
            'cancelled_at' => now(),
        ]);
        $designerOrder->customRequest?->update(['status' => CustomRequestStatus::Cancelled]);
        $order = Order::query()->findOrFail($designerOrder->order_id);
        $this->orderWorkflow->synchronizeParentStatus($order);
        $this->orderWorkflow->synchronizeUnpaidTotals($order);

        if ($order->payment_status !== PaymentStatus::Paid) {
            $order->paymentTransactions()
                ->whereIn('status', [PaymentTransactionStatus::Pending, PaymentTransactionStatus::Initialized])
                ->update(['status' => PaymentTransactionStatus::Abandoned]);
        }
    }

    /**
     * Close a paid order in the designer's account, keeping only what was not refunded.
     */
    /**
     * Close the designer's account for a cancelled order. The amount may include the platform fee
     * returned to the customer when the designer cancelled, which the designer then owes.
     */
    private function settleCancelled(DesignerOrder $designerOrder, int $refundAmount): void
    {
        $order = Order::query()->findOrFail($designerOrder->order_id);

        if ($order->payment_status === PaymentStatus::Paid && $designerOrder->designer_profile_id !== null) {
            $this->finance->settle($designerOrder, $designerOrder->total_minor - $refundAmount);
        }
    }

    private function returnStock(DesignerOrder $designerOrder): void
    {
        $designerOrder->items()
            ->whereNotNull('product_variant_id')
            ->get()
            ->each(fn (OrderItem $item): int => ProductVariant::query()
                ->whereKey($item->product_variant_id)
                ->increment('stock_quantity', $item->quantity));
    }

    private function notifyNewRequest(OrderCancellationRequest $cancellationRequest): void
    {
        $cancellationRequest->loadMissing(['order.user', 'designerOrder.designerProfile.user']);
        $designerOrder = $cancellationRequest->designerOrder;

        if ($cancellationRequest->requester === CancellationRequester::Customer) {
            $designerOrder->designerProfile?->user?->notify(new CustomRequestUpdated('Customer cancellation update', "A cancellation was requested for {$designerOrder->reference}.", route('designer.orders.show', $designerOrder->reference)));
        } else {
            $cancellationRequest->order->user?->notify(new CustomRequestUpdated('Designer cancelled your order', "{$designerOrder->designer_brand_name} cancelled {$designerOrder->reference}. A full refund is pending review.", route('account.orders.show', $cancellationRequest->order->order_number)));
        }

        $this->notifyAdministrators($cancellationRequest);
    }

    private function notifyReviewOutcome(OrderCancellationRequest $cancellationRequest): void
    {
        $cancellationRequest->loadMissing(['order.user', 'designerOrder.designerProfile.user']);
        $message = "Cancellation case for {$cancellationRequest->designerOrder->reference}: {$cancellationRequest->status->label()}.";
        $cancellationRequest->order->user?->notify(new CustomRequestUpdated('Cancellation request updated', $message, route('account.orders.show', $cancellationRequest->order->order_number)));
        $cancellationRequest->designerOrder->designerProfile?->user?->notify(new CustomRequestUpdated('Cancellation request updated', $message, route('designer.orders.show', $cancellationRequest->designerOrder->reference)));
    }

    private function notifyAdministrators(OrderCancellationRequest $cancellationRequest): void
    {
        User::query()
            ->whereIn('role', [UserRole::Staff, UserRole::Administrator])
            ->each(fn (User $administrator) => $administrator->notify(new CustomRequestUpdated('Cancellation review required', "Review {$cancellationRequest->designerOrder->reference}: {$cancellationRequest->eligibility->label()}.", route('admin.cancellation-requests.index'))));
    }

    private function nullableTrim(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
