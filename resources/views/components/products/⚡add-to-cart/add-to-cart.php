<?php

use App\Exceptions\CartException;
use App\Livewire\Forms\AddToCartForm;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\CartService;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component {
    public Product $product;

    public AddToCartForm $form;

    public function mount(Product $product): void
    {
        $this->product = $product;

        $firstAvailableVariant = $this->variants->first(fn (ProductVariant $variant): bool => $variant->stock_quantity > 0);
        $this->form->variantId = $firstAvailableVariant?->id;
    }

    public function add(CartService $cart): void
    {
        if (! Auth::check()) {
            $this->redirectRoute('login', navigate: true);

            return;
        }

        $data = $this->form->validatedSelection();
        $variant = $this->product->variants()
            ->where('is_active', true)
            ->findOrFail($data['variantId']);

        try {
            $cart->add(Auth::user(), $variant, $data['quantity']);
        } catch (CartException $exception) {
            $this->addError('form.'.$exception->field, $exception->getMessage());

            return;
        }

        $this->form->quantity = 1;
        $this->dispatch('cart-updated');
        Flux::toast(variant: 'success', text: 'Added to your bag.');
    }

    public function increaseQuantity(): void
    {
        $maximum = min(CartService::MAXIMUM_QUANTITY_PER_ITEM, $this->selectedVariant?->stock_quantity ?? 1);
        $this->form->quantity = min((int) $this->form->quantity + 1, $maximum);
        $this->resetErrorBag('form.quantity');
    }

    public function decreaseQuantity(): void
    {
        $this->form->quantity = max((int) $this->form->quantity - 1, 1);
        $this->resetErrorBag('form.quantity');
    }

    public function updatedFormVariantId(): void
    {
        $this->form->quantity = 1;
        $this->resetErrorBag(['form.variantId', 'form.quantity']);
    }

    #[Computed]
    public function variants(): Collection
    {
        return $this->product->variants()
            ->where('is_active', true)
            ->orderBy('size')
            ->orderBy('color_name')
            ->get();
    }

    #[Computed]
    public function selectedVariant(): ?ProductVariant
    {
        return $this->variants->firstWhere('id', (int) $this->form->variantId);
    }
};
