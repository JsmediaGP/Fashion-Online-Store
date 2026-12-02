<?php

namespace App\Services;

use App\Enums\DeliveryQuoteStatus;
use App\Enums\FulfilmentMethod;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\DesignerOrder;
use App\Models\DesignerProfile;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\User;
use App\Notifications\DeliveryPricingNeeded;
use App\Notifications\OrderPlaced;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(private PlatformFee $platformFee, private CouponService $coupons) {}

    /** @param array<string, mixed> $data */
    public function place(User $user, array $data): Order
    {
        $order = DB::transaction(function () use ($user, $data): Order {
            $cart = Cart::query()->whereBelongsTo($user)->lockForUpdate()->first();

            if (! $cart) {
                throw ValidationException::withMessages(['cart' => 'Your cart is empty.']);
            }

            $cartItems = CartItem::query()->whereBelongsTo($cart)->orderBy('product_variant_id')->lockForUpdate()->get();

            if ($cartItems->isEmpty()) {
                throw ValidationException::withMessages(['cart' => 'Your cart is empty.']);
            }

            $lines = $this->lockAndValidateLines($cartItems);
            $groups = $lines->groupBy(fn (array $line): int => $line['profile']->id);
            $methods = (array) ($data['fulfilment_methods'] ?? []);

            $this->validateFulfilmentMethods($groups, $methods);

            $awaitingDeliveryQuote = collect($methods)->contains(
                fn (mixed $method): bool => is_string($method)
                    && FulfilmentMethod::from($method)->requiresQuote(),
            );

            $subtotal = (int) $lines->sum(fn (array $line): int => $line['unit_price_minor'] * $line['item']->quantity);
            $platformFee = $this->platformFee->calculate($subtotal);
            $coupon = filled($data['coupon_code'] ?? null) ? $this->coupons->quote((string) $data['coupon_code'], $user, $subtotal, lock: true) : null;
            $discount = $coupon['discount'] ?? 0;
            $platformFee -= $discount;
            $order = Order::create([
                'user_id' => $user->id,
                'policy_version' => config('marketplace.policy_version'),
                'order_number' => $this->uniqueOrderNumber(),
                'status' => $awaitingDeliveryQuote ? OrderStatus::AwaitingDeliveryQuote : OrderStatus::AwaitingPayment,
                'payment_status' => PaymentStatus::Pending,
                'currency' => 'NGN',
                'subtotal_minor' => $subtotal,
                'delivery_fee_minor' => 0,
                'platform_fee_minor' => $platformFee,
                'fee_discount_minor' => $discount,
                'total_minor' => $subtotal + $platformFee,
                'contact_name' => $data['contact_name'],
                'contact_email' => $data['contact_email'],
                'contact_phone' => $data['contact_phone'],
                'address_line_one' => $data['address_line_one'] ?? null,
                'address_line_two' => $data['address_line_two'] ?? null,
                'city' => $data['city'] ?? null,
                'state' => $data['state'] ?? null,
                'delivery_instructions' => $data['delivery_instructions'] ?? null,
                'customer_note' => $data['customer_note'] ?? null,
                'placed_at' => now(),
            ]);

            foreach ($groups->values() as $index => $designerLines) {
                $profile = $designerLines->first()['profile'];
                $method = FulfilmentMethod::from((string) $methods[$profile->id]);
                $designerSubtotal = (int) $designerLines->sum(fn (array $line): int => $line['unit_price_minor'] * $line['item']->quantity);
                $designerOrder = $order->designerOrders()->create([
                    'designer_profile_id' => $profile->id,
                    'reference' => $order->order_number.'-'.str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT),
                    'designer_brand_name' => $profile->brand_name,
                    'status' => $method->requiresQuote() ? OrderStatus::AwaitingDeliveryQuote : OrderStatus::AwaitingPayment,
                    'fulfilment_method' => $method,
                    'subtotal_minor' => $designerSubtotal,
                    'delivery_fee_minor' => 0,
                    'total_minor' => $designerSubtotal,
                    'pickup_address' => $method === FulfilmentMethod::Pickup ? $profile->pickup_address : null,
                ]);

                if ($method->requiresQuote()) {
                    $designerOrder->deliveryQuote()->create([
                        'status' => DeliveryQuoteStatus::Requested,
                        'fulfilment_method' => $method,
                        'origin_state' => $profile->state,
                        'origin_city' => $profile->city,
                        'destination_state' => $data['state'],
                        'destination_city' => $data['city'],
                    ]);
                }

                foreach ($designerLines as $line) {
                    $this->createItemSnapshot($designerOrder, $line);
                    $line['variant']->decrement('stock_quantity', $line['item']->quantity);
                }
            }

            if ($coupon !== null) {
                $this->coupons->redeem($coupon['coupon'], $user, $order, $discount);
            }

            CartItem::query()->whereBelongsTo($cart)->delete();

            return $order->load(['designerOrders.items', 'designerOrders.designerProfile.user']);
        });

        $user->notify(new OrderPlaced($order->order_number, $order->formattedTotal(), $order->status === OrderStatus::AwaitingDeliveryQuote));
        $order->designerOrders
            ->where('status', OrderStatus::AwaitingDeliveryQuote)
            ->each(fn (DesignerOrder $designerOrder) => $designerOrder->designerProfile?->user?->notify(new DeliveryPricingNeeded($designerOrder->reference)));

        return $order;
    }

    /**
     * @param  Collection<int, CartItem>  $cartItems
     * @return Collection<int, array{item: CartItem, variant: ProductVariant, profile: DesignerProfile, unit_price_minor: int}>
     */
    private function lockAndValidateLines(Collection $cartItems): Collection
    {
        return $cartItems->map(function (CartItem $item): array {
            $variant = ProductVariant::query()
                ->with(['product.designerProfile', 'product.primaryImage'])
                ->lockForUpdate()
                ->findOrFail($item->product_variant_id);
            $profile = $variant->product->designerProfile;

            if ($profile === null) {
                throw ValidationException::withMessages(['cart' => "The designer for {$variant->product->name} is no longer available."]);
            }

            if ($profile->canTakeOrders() && ! $profile->is_accepting_orders) {
                throw ValidationException::withMessages(['cart' => "{$profile->brand_name} is not taking new orders right now. Remove their items to continue."]);
            }

            if (! $variant->isAvailableForSale()) {
                throw ValidationException::withMessages(['cart' => "{$variant->product->name} is no longer available."]);
            }

            if ($variant->stock_quantity < $item->quantity) {
                $unit = Str::plural('unit', $variant->stock_quantity);
                $verb = $variant->stock_quantity === 1 ? 'is' : 'are';

                throw ValidationException::withMessages(['cart' => "Only {$variant->stock_quantity} {$unit} of {$variant->product->name} {$verb} available."]);
            }

            return [
                'item' => $item,
                'variant' => $variant,
                'profile' => $profile,
                'unit_price_minor' => $variant->effectivePriceMinor(),
            ];
        });
    }

    /**
     * @param  Collection<int, Collection<int, array{item: CartItem, variant: ProductVariant, profile: DesignerProfile, unit_price_minor: int}>>  $groups
     * @param  array<int|string, mixed>  $methods
     */
    private function validateFulfilmentMethods(Collection $groups, array $methods): void
    {
        foreach ($groups as $profileId => $lines) {
            $profile = $lines->first()['profile'];
            $value = $methods[$profileId] ?? null;
            $method = is_string($value) ? FulfilmentMethod::tryFrom($value) : null;

            if (! $method) {
                throw ValidationException::withMessages(["fulfilment_methods.{$profileId}" => "Choose fulfilment for {$profile->brand_name}."]);
            }

            if ($method->requiresQuote() && ! $profile->delivery_available) {
                throw ValidationException::withMessages(["fulfilment_methods.{$profileId}" => "{$profile->brand_name} does not offer delivery."]);
            }

            if ($method === FulfilmentMethod::Pickup && ! $profile->pickup_available) {
                throw ValidationException::withMessages(["fulfilment_methods.{$profileId}" => "{$profile->brand_name} does not offer pickup."]);
            }
        }
    }

    /** @param array{item: CartItem, variant: ProductVariant, profile: DesignerProfile, unit_price_minor: int} $line */
    private function createItemSnapshot(DesignerOrder $designerOrder, array $line): void
    {
        $variant = $line['variant'];
        $product = $variant->product;
        $quantity = $line['item']->quantity;

        $designerOrder->items()->create([
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'product_name' => $product->name,
            'product_slug' => $product->slug,
            'designer_brand_name' => $line['profile']->brand_name,
            'sku' => $variant->sku,
            'size' => $variant->size,
            'color_name' => $variant->color_name,
            'color_hex' => $variant->color_hex,
            'image_path' => $product->primaryImage?->path,
            'unit_price_minor' => $line['unit_price_minor'],
            'quantity' => $quantity,
            'line_total_minor' => $line['unit_price_minor'] * $quantity,
        ]);
    }

    private function uniqueOrderNumber(): string
    {
        do {
            $number = 'FH-'.now()->format('Ymd').'-'.Str::upper(Str::random(8));
        } while (Order::query()->where('order_number', $number)->exists());

        return $number;
    }
}
