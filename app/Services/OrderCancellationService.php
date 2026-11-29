<?php

namespace App\Services;

use App\Enums\CancellationEligibility;
use App\Enums\CancellationRequester;
use App\Enums\CancellationRequestStatus;
use App\Enums\CustomRequestStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\DesignerOrder;
use App\Models\Order;
use App\Models\OrderCancellationRequest;
use App\Models\User;
use App\Notifications\CustomRequestUpdated;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderCancellationService
{
    public function __construct(public DesignerOrderWorkflow $orderWorkflow) {}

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
            $record->update([
                'reviewed_by_user_id' => $designer->id,
                'reviewed_at' => now(),
            ]);
            $this->cancelDesignerOrder($lockedDesignerOrder, $reason);

            return $record->refresh();
        });

        $this->notifyNewRequest($cancellationRequest);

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
                if ($record->status !== CancellationRequestStatus::RefundPending) {
                    throw ValidationException::withMessages(['action' => 'Only an approved refund can be marked as refunded.']);
                }

                $record->update([
                    'status' => CancellationRequestStatus::Refunded,
                    'refund_reference' => $data['refund_reference'] ?? null,
                    'resolution_note' => $this->nullableTrim($data['resolution_note'] ?? null) ?? $record->resolution_note,
                    'resolved_by_user_id' => $administrator->id,
                    'resolved_at' => now(),
                ]);
                $refundedTotal = (int) $order->cancellationRequests()
                    ->where('status', CancellationRequestStatus::Refunded)
                    ->sum('refund_amount_minor');
                if ($refundedTotal >= $order->total_minor) {
                    $order->update(['payment_status' => PaymentStatus::Refunded]);
                }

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

                return $record->refresh();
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

            return $record->refresh();
        });

        $this->notifyReviewOutcome($reviewedRequest);

        return $reviewedRequest;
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

    private function createRequest(DesignerOrder $designerOrder, User $requestedBy, CancellationRequester $requester, CancellationRequestStatus $status, CancellationEligibility $eligibility, string $reason, ?int $refundAmountMinor): OrderCancellationRequest
    {
        return $designerOrder->cancellationRequests()->create([
            'order_id' => $designerOrder->order_id,
            'requested_by_user_id' => $requestedBy->id,
            'requester' => $requester,
            'status' => $status,
            'eligibility' => $eligibility,
            'reason' => trim($reason),
            'refund_amount_minor' => $refundAmountMinor,
        ]);
    }

    private function cancelDesignerOrder(DesignerOrder $designerOrder, string $reason): void
    {
        $designerOrder->update([
            'status' => OrderStatus::Cancelled,
            'cancellation_reason' => trim($reason),
            'cancelled_at' => now(),
        ]);
        $designerOrder->customRequest?->update(['status' => CustomRequestStatus::Cancelled]);
        $this->orderWorkflow->synchronizeParentStatus($designerOrder->order);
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
