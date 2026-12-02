<?php

use App\Models\Product;
use App\Services\AuthenticationRedirector;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component
{
    #[Locked]
    public int $productId;

    public bool $saved = false;

    public string $variant = 'icon';

    public function mount(int $productId, string $variant = 'icon'): void
    {
        $this->productId = $productId;
        $this->variant = $variant;
        $this->saved = Auth::user()?->wishlistItems()->where('product_id', $productId)->exists() ?? false;
    }

    public function toggle(AuthenticationRedirector $redirector): void
    {
        $user = Auth::user();

        if ($user === null || ! $redirector->usesMarketplace($user)) {
            $this->redirectRoute('login', navigate: true);

            return;
        }

        if ($this->saved) {
            $user->wishlistItems()->where('product_id', $this->productId)->delete();
        } else {
            abort_unless(Product::query()->whereKey($this->productId)->exists(), 404);
            $user->wishlistItems()->firstOrCreate(['product_id' => $this->productId]);
        }

        $this->saved = ! $this->saved;
        $this->dispatch('wishlist-updated');
    }
};
?>

<div class="contents">
    @if ($variant === 'icon')
        <button type="button" wire:click="toggle" wire:loading.attr="disabled" aria-pressed="{{ $saved ? 'true' : 'false' }}" aria-label="{{ $saved ? 'Remove from saved items' : 'Save for later' }}" class="flex size-10 items-center justify-center rounded-full bg-white/95 shadow-sm transition hover:scale-105 {{ $saved ? 'text-asonex-wine' : 'text-asonex-charcoal' }}">
            @if ($saved)<flux:icon.heart variant="solid" class="size-5" />@else<flux:icon.heart class="size-5" />@endif
        </button>
    @else
        <button type="button" wire:click="toggle" wire:loading.attr="disabled" aria-pressed="{{ $saved ? 'true' : 'false' }}" class="designer-button-outline w-full">
            @if ($saved)<flux:icon.heart variant="solid" class="size-5 text-asonex-wine" /> Saved for later @else<flux:icon.heart class="size-5" /> Save for later @endif
        </button>
    @endif
</div>
