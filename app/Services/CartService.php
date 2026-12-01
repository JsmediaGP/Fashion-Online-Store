<?php

namespace App\Services;

use App\Exceptions\CartException;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class CartService
{
    public const MAXIMUM_QUANTITY_PER_ITEM = 99;

    public function add(User $user, ProductVariant $variant, int $quantity): CartItem
    {
        return DB::transaction(function () use ($user, $variant, $quantity): CartItem {
            $lockedVariant = ProductVariant::query()
                ->with(['product.designerProfile'])
                ->lockForUpdate()
                ->findOrFail($variant->id);

            $this->ensurePurchasable($lockedVariant);

            $cart = Cart::query()->firstOrCreate(['user_id' => $user->id]);
            $item = CartItem::query()
                ->whereBelongsTo($cart)
                ->whereBelongsTo($lockedVariant, 'variant')
                ->lockForUpdate()
                ->firstOrNew();

            $newQuantity = ($item->exists ? $item->quantity : 0) + $quantity;
            $this->ensureQuantityIsAvailable($lockedVariant, $newQuantity);

            if (! $item->exists) {
                $item->cart()->associate($cart);
                $item->variant()->associate($lockedVariant);
            }

            $item->quantity = $newQuantity;
            $item->save();

            return $item->load('variant.product');
        });
    }

    public function update(User $user, int $itemId, int $quantity): CartItem
    {
        return DB::transaction(function () use ($user, $itemId, $quantity): CartItem {
            $item = $this->itemOwnedBy($user, $itemId, lock: true);
            $variant = ProductVariant::query()
                ->with(['product.designerProfile'])
                ->lockForUpdate()
                ->findOrFail($item->product_variant_id);

            $this->ensurePurchasable($variant);
            $this->ensureQuantityIsAvailable($variant, $quantity);

            $item->update(['quantity' => $quantity]);

            return $item->load('variant.product');
        });
    }

    public function remove(User $user, int $itemId): void
    {
        DB::transaction(function () use ($user, $itemId): void {
            $this->itemOwnedBy($user, $itemId, lock: true)->delete();
        });
    }

    public function cartFor(User $user): ?Cart
    {
        return Cart::query()
            ->whereBelongsTo($user)
            ->with([
                'items' => fn ($query) => $query->oldest('id'),
                'items.variant.product.primaryImage',
                'items.variant.product.designerProfile',
                'items.variant.product.category',
            ])
            ->first();
    }

    /** @return Collection<int, CartItem> */
    public function itemsFor(User $user): Collection
    {
        $cart = $this->cartFor($user);

        return $cart ? $cart->items : new Collection;
    }

    public function subtotalMinor(User $user): int
    {
        return $this->itemsFor($user)->sum(fn (CartItem $item): int => $item->subtotalMinor());
    }

    public function totalQuantity(User $user): int
    {
        return (int) CartItem::query()
            ->whereHas('cart', fn ($query) => $query->whereBelongsTo($user))
            ->sum('quantity');
    }

    private function ensurePurchasable(ProductVariant $variant): void
    {
        $designer = $variant->product->designerProfile;

        if ($designer->canTakeOrders() && ! $designer->is_accepting_orders) {
            throw new CartException('variantId', "{$designer->brand_name} is not taking new orders right now.");
        }

        if (! $variant->isAvailableForSale()) {
            throw new CartException('variantId', 'This option is no longer available for purchase.');
        }

        if ($variant->stock_quantity < 1) {
            throw new CartException('variantId', 'This option is currently sold out.');
        }
    }

    private function ensureQuantityIsAvailable(ProductVariant $variant, int $quantity): void
    {
        if ($quantity < 1) {
            throw new CartException('quantity', 'Quantity must be at least one.');
        }

        if ($quantity > self::MAXIMUM_QUANTITY_PER_ITEM) {
            throw new CartException('quantity', 'You can add up to 99 units of one option.');
        }

        if ($quantity > $variant->stock_quantity) {
            throw new CartException('quantity', "Only {$variant->stock_quantity} units are currently available.");
        }
    }

    private function itemOwnedBy(User $user, int $itemId, bool $lock = false): CartItem
    {
        return CartItem::query()
            ->whereKey($itemId)
            ->whereHas('cart', fn ($query) => $query->whereBelongsTo($user))
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->firstOrFail();
    }
}
