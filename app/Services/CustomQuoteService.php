<?php

namespace App\Services;

use App\Enums\CustomQuoteStatus;
use App\Enums\CustomRequestStatus;
use App\Enums\DeliveryQuoteStatus;
use App\Enums\FulfilmentMethod;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\CustomQuote;
use App\Models\CustomRequest;
use App\Models\DesignerProfile;
use App\Models\Order;
use App\Models\User;
use App\Notifications\CustomRequestUpdated;
use App\Notifications\DeliveryPricingNeeded;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CustomQuoteService
{
    public function __construct(private PlatformFee $platformFee) {}

    /** @param array<string, mixed> $data */
    public function send(CustomRequest $customRequest, DesignerProfile $designer, array $data): CustomQuote
    {
        $quote = DB::transaction(function () use ($customRequest, $designer, $data): CustomQuote {
            $lockedRequest = CustomRequest::query()->lockForUpdate()->findOrFail($customRequest->id);
            if ($lockedRequest->designer_profile_id !== $designer->id) {
                abort(404);
            }
            $designer->ensurePayoutDetails('quote');
            if (! $lockedRequest->status->isBeforeAgreement()) {
                throw ValidationException::withMessages(['quote' => 'This request can no longer be quoted.']);
            }

            $lockedRequest->quotes()->where('status', CustomQuoteStatus::Sent)->update(['status' => CustomQuoteStatus::Superseded]);
            $lineItems = $this->normalizeLineItems($data['line_items'] ?? []);

            $quote = $lockedRequest->quotes()->create([
                'designer_profile_id' => $designer->id,
                'version' => ((int) $lockedRequest->quotes()->max('version')) + 1,
                'status' => CustomQuoteStatus::Sent,
                'line_items' => $lineItems,
                'subtotal_minor' => collect($lineItems)->sum('amount_minor'),
                'production_days' => $data['production_days'],
                'expected_completion_date' => $data['expected_completion_date'] ?? null,
                'expires_at' => $data['expires_at'],
                'notes' => $data['notes'] ?? null,
            ]);
            $lockedRequest->update(['status' => CustomRequestStatus::QuoteSent, 'quoted_at' => now()]);

            return $quote->load('customRequest.user');
        });

        $quote->customRequest->user->notify(new CustomRequestUpdated(
            'Your custom quote is ready',
            "{$designer->brand_name} sent quote v{$quote->version} for {$quote->customRequest->reference}.",
            route('account.custom-requests.show', $quote->customRequest),
        ));

        return $quote;
    }

    public function accept(CustomRequest $customRequest, CustomQuote $quote, User $customer): Order
    {
        $order = DB::transaction(function () use ($customRequest, $quote, $customer): Order {
            $lockedRequest = CustomRequest::query()->lockForUpdate()->findOrFail($customRequest->id);
            $lockedQuote = CustomQuote::query()->lockForUpdate()->findOrFail($quote->id);

            if ($lockedRequest->user_id !== $customer->id || $lockedQuote->custom_request_id !== $lockedRequest->id) {
                abort(404);
            }
            if ($lockedQuote->status !== CustomQuoteStatus::Sent || ! $lockedRequest->status->isBeforeAgreement()) {
                throw ValidationException::withMessages(['quote' => 'This quote is no longer available.']);
            }
            if ($lockedQuote->expires_at->isPast()) {
                $lockedQuote->update(['status' => CustomQuoteStatus::Expired]);
                throw ValidationException::withMessages(['quote' => 'This quote has expired. Ask the designer for a revision.']);
            }

            $designer = DesignerProfile::query()->findOrFail($lockedRequest->designer_profile_id);
            $needsDeliveryQuote = $lockedRequest->fulfilment_method->requiresQuote();
            $orderStatus = $needsDeliveryQuote ? OrderStatus::AwaitingDeliveryQuote : OrderStatus::AwaitingPayment;
            $platformFee = $this->platformFee->calculate($lockedQuote->subtotal_minor);
            $order = Order::create([
                'user_id' => $customer->id,
                'policy_version' => config('marketplace.policy_version'),
                'order_number' => $this->orderNumber(),
                'status' => $orderStatus,
                'payment_status' => PaymentStatus::Pending,
                'currency' => 'NGN',
                'subtotal_minor' => $lockedQuote->subtotal_minor,
                'delivery_fee_minor' => 0,
                'platform_fee_minor' => $platformFee,
                'total_minor' => $lockedQuote->subtotal_minor + $platformFee,
                'contact_name' => $lockedRequest->contact_name,
                'contact_email' => $lockedRequest->contact_email,
                'contact_phone' => $lockedRequest->contact_phone,
                'address_line_one' => $lockedRequest->address_line_one,
                'address_line_two' => $lockedRequest->address_line_two,
                'city' => $lockedRequest->city,
                'state' => $lockedRequest->state,
                'delivery_instructions' => $lockedRequest->delivery_instructions,
                'customer_note' => $lockedRequest->customer_note,
                'placed_at' => now(),
            ]);
            $designerOrder = $order->designerOrders()->create([
                'designer_profile_id' => $designer->id,
                'reference' => $order->order_number.'-01',
                'designer_brand_name' => $designer->brand_name,
                'status' => $orderStatus,
                'fulfilment_method' => $lockedRequest->fulfilment_method,
                'subtotal_minor' => $lockedQuote->subtotal_minor,
                'delivery_fee_minor' => 0,
                'total_minor' => $lockedQuote->subtotal_minor,
                'pickup_address' => $lockedRequest->fulfilment_method === FulfilmentMethod::Pickup ? $designer->pickup_address : null,
            ]);
            $designerOrder->items()->create([
                'product_name' => $lockedRequest->quantity.' × '.$lockedRequest->outfit_type,
                'designer_brand_name' => $designer->brand_name,
                'sku' => $lockedRequest->reference,
                'size' => 'Custom',
                'color_name' => $lockedRequest->color ?: 'As agreed',
                'unit_price_minor' => $lockedQuote->subtotal_minor,
                'quantity' => 1,
                'line_total_minor' => $lockedQuote->subtotal_minor,
            ]);

            if ($needsDeliveryQuote) {
                $designerOrder->deliveryQuote()->create([
                    'status' => DeliveryQuoteStatus::Requested,
                    'fulfilment_method' => $lockedRequest->fulfilment_method,
                    'origin_state' => $designer->state,
                    'origin_city' => $designer->city,
                    'destination_state' => $lockedRequest->state,
                    'destination_city' => $lockedRequest->city,
                ]);
            }

            $lockedQuote->update(['status' => CustomQuoteStatus::Accepted, 'accepted_at' => now()]);
            $lockedRequest->update([
                'accepted_quote_id' => $lockedQuote->id,
                'designer_order_id' => $designerOrder->id,
                'status' => $needsDeliveryQuote ? CustomRequestStatus::AwaitingDeliveryQuote : CustomRequestStatus::AwaitingPayment,
                'accepted_at' => now(),
            ]);

            return $order->load(['designerOrders.deliveryQuote', 'designerOrders.designerProfile.user']);
        });

        $designerOrder = $order->designerOrders->firstOrFail();
        $designerOrder->designerProfile?->user?->notify($order->status === OrderStatus::AwaitingDeliveryQuote
            ? new DeliveryPricingNeeded($designerOrder->reference)
            : new CustomRequestUpdated('Your custom quote was accepted', "{$customer->name} accepted the quote for {$customRequest->reference}. Production can begin after payment.", route('designer.custom-requests.show', $customRequest)));

        return $order;
    }

    private function orderNumber(): string
    {
        do {
            $number = 'ASX-'.now()->format('Ymd').'-'.Str::upper(Str::random(8));
        } while (Order::query()->where('order_number', $number)->exists());

        return $number;
    }

    /** @return array<int, array{description: string, amount_minor: int}> */
    private function normalizeLineItems(mixed $value): array
    {
        if (! is_array($value)) {
            throw ValidationException::withMessages(['line_items' => 'Add at least one quote line.']);
        }

        $lineItems = [];
        foreach ($value as $item) {
            if (! is_array($item) || ! is_string($item['description'] ?? null) || ! is_numeric($item['amount'] ?? null)) {
                throw ValidationException::withMessages(['line_items' => 'Each quote line needs a description and amount.']);
            }

            $lineItems[] = [
                'description' => trim($item['description']),
                'amount_minor' => (int) round((float) $item['amount'] * 100),
            ];
        }

        return $lineItems;
    }
}
