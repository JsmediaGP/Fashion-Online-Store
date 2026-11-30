<?php

use App\Exceptions\CartException;
use App\Models\CartItem;
use App\Services\CartService;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.marketplace'), Title('Shopping cart')] class extends Component
{
    private CartService $cart;

    public function boot(CartService $cart): void
    {
        $this->cart = $cart;
    }

    public function increase(int $itemId): void
    {
        $item = $this->findItem($itemId);
        $this->changeQuantity($item, $item->quantity + 1);
    }

    public function decrease(int $itemId): void
    {
        $item = $this->findItem($itemId);

        if ($item->quantity === 1) {
            $this->remove($itemId);

            return;
        }

        $this->changeQuantity($item, $item->quantity - 1);
    }

    public function remove(int $itemId): void
    {
        $this->findItem($itemId);
        $this->cart->remove(Auth::user(), $itemId);
        $this->refreshCart();

        Flux::toast(variant: 'success', text: 'Item removed from your bag.');
    }

    #[Computed]
    public function items(): Collection
    {
        return $this->cart->itemsFor(Auth::user());
    }

    #[Computed]
    public function subtotalMinor(): int
    {
        return $this->items->sum(fn (CartItem $item): int => $item->subtotalMinor());
    }

    #[Computed]
    public function totalQuantity(): int
    {
        return (int) $this->items->sum('quantity');
    }

    private function changeQuantity(CartItem $item, int $quantity): void
    {
        try {
            $this->cart->update(Auth::user(), $item->id, $quantity);
        } catch (CartException $exception) {
            Flux::toast(variant: 'danger', text: $exception->getMessage());

            return;
        }

        $this->refreshCart();
        $this->dispatch('cart-updated');
    }

    private function findItem(int $itemId): CartItem
    {
        return $this->items->firstWhere('id', $itemId) ?? abort(404);
    }

    private function refreshCart(): void
    {
        unset($this->items, $this->subtotalMinor, $this->totalQuantity);
        $this->dispatch('cart-updated');
    }
};
