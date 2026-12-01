<div class="mt-7 designer-panel p-5">
    <div class="flex items-center justify-between gap-4">
        <div>
            <p class="font-semibold">Choose your option</p>
            <p class="mt-1 text-sm text-black/60">Select the exact size and colour you want.</p>
        </div>
        <span class="text-sm font-semibold {{ $this->variants->sum('stock_quantity') > 0 ? 'text-emerald-700' : 'text-red-600' }}">
            {{ $this->variants->sum('stock_quantity') > 0 ? $this->variants->sum('stock_quantity').' available' : 'Sold out' }}
        </span>
    </div>

    <div class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
        @foreach ($this->variants as $variant)
            <label wire:key="product-variant-{{ $variant->id }}" @class([
                'relative flex cursor-pointer items-center gap-3 rounded-xl border p-3 transition',
                'border-asonex-emerald bg-asonex-ivory ring-1 ring-asonex-emerald' => (int) $form->variantId === $variant->id,
                'border-asonex-gold/20 hover:border-black/30' => (int) $form->variantId !== $variant->id && $variant->stock_quantity > 0,
                'cursor-not-allowed border-black/5 bg-black/[0.03] opacity-55' => $variant->stock_quantity < 1,
            ])>
                <input wire:model.live="form.variantId" type="radio" value="{{ $variant->id }}" class="sr-only" @disabled($variant->stock_quantity < 1) />
                <span class="size-7 shrink-0 rounded-full border border-black/15" style="background-color: {{ $variant->color_hex ?: '#d4d4d4' }}"></span>
                <span class="min-w-0 flex-1">
                    <span class="block font-semibold">{{ $variant->size }} · {{ $variant->color_name }}</span>
                    <span class="mt-0.5 block text-xs text-black/60">
                        {{ $variant->stock_quantity > 0 ? $variant->stock_quantity.' in stock' : 'Sold out' }}
                        @if ($variant->price_minor) · ₦{{ number_format($variant->effectivePriceMinor() / 100, 2) }} @endif
                    </span>
                </span>
            </label>
        @endforeach
    </div>
    <flux:error name="form.variantId" class="mt-3" />

    @if ($this->variants->sum('stock_quantity') > 0)
        <div class="mt-5 grid gap-4 sm:grid-cols-[10rem_minmax(0,1fr)] lg:grid-cols-1 2xl:grid-cols-[10rem_minmax(0,1fr)]">
            <div>
                <p class="text-sm font-semibold text-black/70">Quantity</p>
                <div class="mt-2 inline-flex h-11 items-center rounded-xl border border-black/15 bg-white">
                    <button wire:click="decreaseQuantity" wire:loading.attr="disabled" type="button" class="flex size-11 items-center justify-center text-xl font-semibold transition hover:bg-black/5 disabled:opacity-40" aria-label="Decrease quantity">−</button>
                    <input wire:model.blur="form.quantity" type="number" min="1" max="99" class="h-10 w-12 border-0 bg-transparent p-0 text-center text-base font-semibold tabular-nums focus:ring-0" aria-label="Quantity" />
                    <button wire:click="increaseQuantity" wire:loading.attr="disabled" type="button" class="flex size-11 items-center justify-center text-xl font-semibold transition hover:bg-black/5 disabled:opacity-40" aria-label="Increase quantity" @disabled($this->selectedVariant && (int) $form->quantity >= $this->selectedVariant->stock_quantity)>+</button>
                </div>
            </div>
            <div class="self-end">
                @auth
                    <flux:button wire:click="add" wire:loading.attr="disabled" wire:target="add" icon="shopping-cart" variant="primary" class="w-full">Add {{ (int) $form->quantity }} to cart</flux:button>
                @else
                    <flux:button :href="route('login')" icon="shopping-cart" variant="primary" class="w-full" wire:navigate>Sign in to add to cart</flux:button>
                @endauth
            </div>
        </div>
        <flux:error name="form.quantity" class="mt-3" />
        <p wire:loading wire:target="add" class="mt-3 text-sm font-medium text-asonex-emerald">Adding your selection…</p>
    @endif
</div>
