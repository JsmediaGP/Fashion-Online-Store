<?php

use App\Services\CartService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component {
    public string $context = 'header';

    private CartService $cart;

    public function boot(CartService $cart): void
    {
        $this->cart = $cart;
    }

    #[Computed]
    public function quantity(): int
    {
        if (! Auth::check()) {
            return 0;
        }

        return $this->cart->totalQuantity(Auth::user());
    }

    #[On('cart-updated')]
    public function refreshQuantity(): void
    {
        unset($this->quantity);
    }
};
