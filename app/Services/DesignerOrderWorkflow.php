<?php

namespace App\Services;

use App\Enums\CustomRequestStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\DesignerOrder;
use App\Models\Order;
use App\Notifications\CustomRequestUpdated;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DesignerOrderWorkflow
{
    public function __construct(
        private PlatformFee $platformFee,
        private DesignerFinanceService $finance,
    ) {}

    /**
     * @param  array{tracking_reference?: string|null, fulfilment_note?: string|null, cancellation_reason?: string|null}  $data
     */
    public function transition(DesignerOrder $designerOrder, OrderStatus $nextStatus, array $data): DesignerOrder
    {
        $updatedOrder = DB::transaction(function () use ($designerOrder, $nextStatus, $data): DesignerOrder {
            $lockedOrder = DesignerOrder::query()->lockForUpdate()->findOrFail($designerOrder->id);
            $parentOrder = Order::query()->lockForUpdate()->findOrFail($lockedOrder->order_id);

            if ($parentOrder->payment_status !== PaymentStatus::Paid) {
                throw ValidationException::withMessages([
                    'status' => 'This order cannot be fulfilled until its payment is confirmed.',
                ]);
            }

            $this->ensureNoPendingCancellation($lockedOrder);

            if ($nextStatus === OrderStatus::Processing) {
                $lockedOrder->designerProfile?->ensurePayoutDetails('status');
            }

            if (! in_array($nextStatus, $this->availableTransitions($lockedOrder), true)) {
                throw ValidationException::withMessages([
                    'status' => "This order cannot move from {$lockedOrder->status->label()} to {$nextStatus->label()}.",
                ]);
            }

            $attributes = [
                'status' => $nextStatus,
                'fulfilment_note' => $this->nullableTrim($data['fulfilment_note'] ?? null),
            ];

            if ($nextStatus === OrderStatus::Shipped) {
                $attributes['tracking_reference'] = $this->nullableTrim($data['tracking_reference'] ?? null);
            }

            if ($nextStatus === OrderStatus::Cancelled) {
                $reason = trim((string) ($data['cancellation_reason'] ?? ''));

                if ($reason === '') {
                    throw ValidationException::withMessages([
                        'cancellation_reason' => 'Explain why this order is being cancelled.',
                    ]);
                }

                $attributes['cancellation_reason'] = $reason;
            }

            $attributes[$this->timestampColumn($nextStatus)] = now();
            $lockedOrder->update($attributes);
            if ($nextStatus === OrderStatus::Processing) {
                $lockedOrder->customRequest?->update(['status' => CustomRequestStatus::InProduction]);

                if ($lockedOrder->customRequest !== null) {
                    $this->finance->startWork($lockedOrder);
                }
            }
            if ($nextStatus === OrderStatus::ReadyForPickup) {
                $lockedOrder->customRequest?->update(['status' => CustomRequestStatus::Ready]);
            }
            $this->synchronizeParentStatus($parentOrder);

            return $lockedOrder->refresh()->load(['order.user', 'items']);
        });

        if ($nextStatus === OrderStatus::Processing) {
            $updatedOrder->order->user?->notify(new CustomRequestUpdated('Your order is being prepared', "{$updatedOrder->designer_brand_name} has started work on {$updatedOrder->reference}.", route('account.orders.show', $updatedOrder->order->order_number)));
        }

        return $updatedOrder;
    }

    /** @return array<int, OrderStatus> */
    public function availableTransitions(DesignerOrder $designerOrder): array
    {
        return match ($designerOrder->status) {
            OrderStatus::Confirmed => [OrderStatus::Processing, OrderStatus::Cancelled],
            OrderStatus::Processing => [
                ...($designerOrder->fulfilment_method->requiresQuote() ? [] : [OrderStatus::ReadyForPickup]),
                OrderStatus::Cancelled,
            ],
            default => [],
        };
    }

    public function ensureNoPendingCancellation(DesignerOrder $designerOrder): void
    {
        if ($designerOrder->hasPendingCancellation()) {
            throw ValidationException::withMessages([
                'cancellation' => 'A cancellation request is under review. Wait for the decision before continuing this order.',
            ]);
        }
    }

    private function timestampColumn(OrderStatus $status): string
    {
        return match ($status) {
            OrderStatus::Processing => 'processing_at',
            OrderStatus::Shipped => 'shipped_at',
            OrderStatus::ReadyForPickup => 'ready_for_pickup_at',
            OrderStatus::Delivered => 'delivered_at',
            OrderStatus::Cancelled => 'cancelled_at',
            default => throw ValidationException::withMessages(['status' => 'That order status cannot be set manually.']),
        };
    }

    public function synchronizeParentStatus(Order $order): void
    {
        /** @var Collection<int, OrderStatus> $statuses */
        $statuses = $order->designerOrders()->get(['status'])->map(
            fn (DesignerOrder $designerOrder): OrderStatus => $designerOrder->status,
        );
        $activeStatuses = $statuses->reject(
            fn (OrderStatus $status): bool => $status === OrderStatus::Cancelled,
        )->values();

        $status = match (true) {
            $activeStatuses->isEmpty() => OrderStatus::Cancelled,
            $activeStatuses->every(fn (OrderStatus $item): bool => $item === OrderStatus::Delivered) => OrderStatus::Delivered,
            $activeStatuses->contains(OrderStatus::AwaitingDeliveryQuote) => OrderStatus::AwaitingDeliveryQuote,
            $activeStatuses->contains(OrderStatus::AwaitingPayment) => OrderStatus::AwaitingPayment,
            $activeStatuses->contains(OrderStatus::Confirmed) => OrderStatus::Confirmed,
            $activeStatuses->every(fn (OrderStatus $item): bool => $item === OrderStatus::Shipped) => OrderStatus::Shipped,
            $activeStatuses->every(fn (OrderStatus $item): bool => $item === OrderStatus::ReadyForPickup) => OrderStatus::ReadyForPickup,
            default => OrderStatus::Processing,
        };

        $order->update(['status' => $status]);
    }

    /**
     * Recalculate what the customer owes from the designer orders that are still active.
     */
    public function synchronizeUnpaidTotals(Order $order): void
    {
        if (! in_array($order->payment_status, [PaymentStatus::Pending, PaymentStatus::Failed], true)) {
            return;
        }

        $activeOrders = $order->designerOrders()
            ->whereNot('status', OrderStatus::Cancelled)
            ->get(['subtotal_minor', 'delivery_fee_minor', 'total_minor']);

        if ($activeOrders->isEmpty()) {
            return;
        }

        $subtotal = (int) $activeOrders->sum('subtotal_minor');
        $fullFee = $order->platform_fee_minor + (int) $order->fee_discount_minor > 0 ? $this->platformFee->calculate($subtotal) : 0;
        $discount = min((int) $order->fee_discount_minor, $fullFee);
        $platformFee = $fullFee - $discount;

        $order->update([
            'subtotal_minor' => $subtotal,
            'delivery_fee_minor' => (int) $activeOrders->sum('delivery_fee_minor'),
            'platform_fee_minor' => $platformFee,
            'fee_discount_minor' => $discount,
            'total_minor' => (int) $activeOrders->sum('total_minor') + $platformFee,
        ]);
    }

    private function nullableTrim(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
