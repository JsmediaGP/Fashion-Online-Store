<?php

namespace App\Services;

use App\Enums\CustomRequestStatus;
use App\Enums\DeliveryQuoteStatus;
use App\Enums\FulfilmentMethod;
use App\Enums\OrderStatus;
use App\Models\DeliveryQuote;
use App\Models\DesignerOrder;
use App\Models\Order;
use App\Notifications\CustomRequestUpdated;
use App\Notifications\DeliveryQuoteReady;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeliveryQuoteService
{
    public function __construct(private DesignerOrderWorkflow $workflow) {}

    /** @param array<string, mixed> $data */
    public function submit(DeliveryQuote $quote, array $data): DeliveryQuote
    {
        $submittedQuote = DB::transaction(function () use ($quote, $data): DeliveryQuote {
            $lockedQuote = DeliveryQuote::query()->lockForUpdate()->findOrFail($quote->id);

            if ($lockedQuote->status === DeliveryQuoteStatus::Accepted) {
                throw ValidationException::withMessages([
                    'delivery_quote' => 'An accepted delivery quote can no longer be changed.',
                ]);
            }

            $designerOrder = DesignerOrder::query()->lockForUpdate()->findOrFail($lockedQuote->designer_order_id);
            $this->ensureAwaitingQuote($designerOrder);
            $designerOrder->designerProfile?->ensurePayoutDetails('delivery_quote');

            if ($lockedQuote->fulfilment_method === FulfilmentMethod::TerminalDelivery
                && blank($data['destination_terminal'] ?? null)) {
                throw ValidationException::withMessages([
                    'destination_terminal' => 'Enter the terminal where the customer will collect this parcel.',
                ]);
            }

            $deliveryFee = $this->minorUnits($data['delivery_fee']);
            $packagingFee = $this->minorUnits($data['packaging_fee'] ?? 0);
            $serviceFee = 0;

            $lockedQuote->update([
                'status' => DeliveryQuoteStatus::Quoted,
                'provider_name' => $this->nullableTrim($data['provider_name'] ?? null),
                'service_name' => $this->nullableTrim($data['service_name'] ?? null),
                'origin_terminal' => $this->nullableTrim($data['origin_terminal'] ?? null),
                'destination_terminal' => $this->nullableTrim($data['destination_terminal'] ?? null),
                'delivery_fee_minor' => $deliveryFee,
                'packaging_fee_minor' => $packagingFee,
                'service_fee_minor' => $serviceFee,
                'total_fee_minor' => $deliveryFee + $packagingFee + $serviceFee,
                'estimated_min_days' => $data['estimated_min_days'],
                'estimated_max_days' => $data['estimated_max_days'],
                'designer_note' => $this->nullableTrim($data['designer_note'] ?? null),
                'revision' => $lockedQuote->revision + 1,
                'expires_at' => CarbonImmutable::parse((string) $data['expires_at'])->endOfDay(),
                'quoted_at' => now(),
                'accepted_at' => null,
                'declined_at' => null,
            ]);

            return $lockedQuote->refresh();
        });

        $designerOrder = $submittedQuote->designerOrder()->with('order.user')->firstOrFail();
        $designerOrder->order->user?->notify(new DeliveryQuoteReady($designerOrder->order->order_number, $designerOrder->designer_brand_name, $submittedQuote->formattedTotal()));

        return $submittedQuote;
    }

    public function accept(DeliveryQuote $quote): DeliveryQuote
    {
        $hasExpired = false;
        $wasAccepted = false;

        $acceptedQuote = DB::transaction(function () use ($quote, &$hasExpired, &$wasAccepted): DeliveryQuote {
            $lockedQuote = DeliveryQuote::query()->lockForUpdate()->findOrFail($quote->id);
            $designerOrder = DesignerOrder::query()->lockForUpdate()->findOrFail($lockedQuote->designer_order_id);
            $order = Order::query()->lockForUpdate()->findOrFail($designerOrder->order_id);

            if ($lockedQuote->status === DeliveryQuoteStatus::Accepted) {
                return $lockedQuote;
            }

            $this->ensureAwaitingQuote($designerOrder);

            if ($lockedQuote->status !== DeliveryQuoteStatus::Quoted) {
                throw ValidationException::withMessages([
                    'delivery_quote' => 'This delivery quote is not ready to accept.',
                ]);
            }

            if ($lockedQuote->expires_at?->isPast()) {
                $lockedQuote->update(['status' => DeliveryQuoteStatus::Expired]);
                $hasExpired = true;

                return $lockedQuote->refresh();
            }

            $lockedQuote->update([
                'status' => DeliveryQuoteStatus::Accepted,
                'accepted_at' => now(),
            ]);
            $designerOrder->update([
                'status' => OrderStatus::AwaitingPayment,
                'delivery_fee_minor' => $lockedQuote->total_fee_minor,
                'total_minor' => $designerOrder->subtotal_minor + $lockedQuote->total_fee_minor,
            ]);
            $designerOrder->customRequest?->update(['status' => CustomRequestStatus::AwaitingPayment]);

            $allReadyForPayment = ! $order->designerOrders()
                ->where('status', OrderStatus::AwaitingDeliveryQuote)
                ->exists();
            $order->update([
                'status' => $allReadyForPayment ? OrderStatus::AwaitingPayment : OrderStatus::AwaitingDeliveryQuote,
            ]);
            $this->workflow->synchronizeUnpaidTotals($order);
            $wasAccepted = true;

            return $lockedQuote->refresh();
        });

        if ($hasExpired) {
            throw ValidationException::withMessages([
                'delivery_quote' => 'This delivery quote has expired. Ask the designer for a new quote.',
            ]);
        }

        if ($wasAccepted) {
            $designerOrder = $acceptedQuote->designerOrder()->with('designerProfile.user')->firstOrFail();
            $designerOrder->designerProfile?->user?->notify(new CustomRequestUpdated('Delivery price accepted', "The customer accepted your delivery price for {$designerOrder->reference} and can now pay.", route('designer.orders.show', $designerOrder->reference)));
        }

        return $acceptedQuote;
    }

    private function ensureAwaitingQuote(DesignerOrder $designerOrder): void
    {
        if ($designerOrder->status !== OrderStatus::AwaitingDeliveryQuote) {
            throw ValidationException::withMessages([
                'delivery_quote' => 'This order is no longer waiting for a delivery quote.',
            ]);
        }
    }

    private function minorUnits(mixed $amount): int
    {
        $normalized = number_format((float) $amount, 2, '.', '');
        [$whole, $fraction] = explode('.', $normalized);

        return ((int) $whole * 100) + (int) $fraction;
    }

    private function nullableTrim(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
