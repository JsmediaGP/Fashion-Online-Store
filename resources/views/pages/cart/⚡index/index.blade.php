<div class="mx-auto w-full max-w-7xl space-y-8 px-4 py-8 sm:px-6 lg:py-10">
    <header class="flex flex-col gap-4 border-b border-zinc-200 pb-7 dark:border-zinc-700 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-sm font-bold uppercase tracking-[0.16em] text-[#8b5e3c]">Your selection</p>
            <h1 class="mt-2 flex items-center gap-3 font-display text-4xl font-semibold tracking-tight text-zinc-950 dark:text-white"><flux:icon.shopping-cart class="size-9 text-[#70263d]" /> Shopping cart</h1>
            <p class="mt-2 text-base text-zinc-600 dark:text-zinc-300">{{ $this->totalQuantity }} {{ \Illuminate\Support\Str::plural('item', $this->totalQuantity) }} selected</p>
        </div>
        <flux:button :href="route('shop')" variant="filled">Continue shopping</flux:button>
    </header>

    @if ($this->items->isEmpty())
        <section class="rounded-3xl border border-dashed border-zinc-300 bg-white px-6 py-20 text-center dark:border-zinc-700 dark:bg-zinc-900">
            <div class="mx-auto flex size-14 items-center justify-center rounded-full bg-[#f2ece4] text-[#70263d]"><flux:icon.shopping-bag class="size-7" /></div>
            <h2 class="mt-5 font-display text-3xl font-semibold text-zinc-950 dark:text-white">Your cart is ready for something special</h2>
            <p class="mx-auto mt-2 max-w-md text-base leading-7 text-zinc-500">Explore ready-to-wear pieces from Nigerian designers and add your preferred size and colour.</p>
            <flux:button :href="route('shop')" variant="primary" class="mt-7">Explore the shop</flux:button>
        </section>
    @else
        <div class="grid gap-8 lg:grid-cols-[1fr_22rem]">
            <section class="space-y-4" aria-label="Bag items">
                @foreach ($this->items as $item)
                    @php
                        $variant = $item->variant;
                        $product = $variant->product;
                        $isAvailable = $variant->canAddToCart();
                    @endphp
                    <article wire:key="cart-item-{{ $item->id }}" class="grid gap-5 rounded-3xl border border-zinc-200 bg-white p-4 shadow-sm dark:border-zinc-700 dark:bg-zinc-900 sm:grid-cols-[9rem_1fr] sm:p-5">
                        <a href="{{ route('products.show', $product) }}" class="aspect-[3/4] overflow-hidden rounded-2xl bg-[#eee8e1]">
                            @if ($product->primaryImage)
                                <img src="{{ asset('storage/'.$product->primaryImage->path) }}" alt="{{ $product->primaryImage->alt_text ?: $product->name }}" class="size-full object-cover" />
                            @endif
                        </a>

                        <div class="flex min-w-0 flex-col justify-between gap-5">
                            <div class="flex items-start justify-between gap-5">
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-[#8b5e3c]">{{ $product->designerProfile->brand_name }}</p>
                                    <a href="{{ route('products.show', $product) }}" class="mt-1 block truncate text-lg font-semibold text-zinc-950 hover:text-[#70263d] dark:text-white">{{ $product->name }}</a>
                                    <div class="mt-3 flex flex-wrap items-center gap-3 text-sm text-zinc-500">
                                        <span>Size {{ $variant->size }}</span>
                                        <span class="inline-flex items-center gap-1.5"><span class="size-3.5 rounded-full border border-black/10" style="background-color: {{ $variant->color_hex ?: '#d4d4d4' }}"></span>{{ $variant->color_name }}</span>
                                    </div>
                                </div>
                                <p class="shrink-0 font-semibold text-zinc-950 dark:text-white">₦{{ number_format($item->subtotalMinor() / 100, 2) }}</p>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-4">
                                <div>
                                    <div class="inline-flex items-center rounded-xl border border-zinc-200 dark:border-zinc-700">
                                        <button wire:click="decrease({{ $item->id }})" wire:loading.attr="disabled" type="button" class="flex size-11 items-center justify-center text-xl font-semibold transition hover:bg-zinc-100 dark:hover:bg-zinc-800" aria-label="Decrease quantity">−</button>
                                        <span class="min-w-11 text-center text-base font-semibold tabular-nums" aria-label="Quantity">{{ $item->quantity }}</span>
                                        <button wire:click="increase({{ $item->id }})" wire:loading.attr="disabled" type="button" class="flex size-11 items-center justify-center text-xl font-semibold transition hover:bg-zinc-100 disabled:opacity-40 dark:hover:bg-zinc-800" aria-label="Increase quantity" @disabled(! $isAvailable || $item->quantity >= $variant->stock_quantity)>+</button>
                                    </div>
                                    <p class="mt-2 text-xs {{ $isAvailable ? 'text-zinc-500' : 'font-semibold text-red-600' }}">{{ $isAvailable ? $variant->stock_quantity.' currently available' : 'This option is no longer available' }}</p>
                                </div>
                                <button wire:click="remove({{ $item->id }})" wire:confirm="Remove this item from your bag?" type="button" class="text-sm font-semibold text-red-600 hover:text-red-800">Remove</button>
                            </div>
                        </div>
                    </article>
                @endforeach
            </section>

            <aside class="h-fit rounded-3xl bg-[#201c1a] p-6 text-white lg:sticky lg:top-8">
                <p class="text-sm font-bold uppercase tracking-[0.14em] text-[#c7a06a]">Order summary</p>
                <div class="mt-6 space-y-4 text-sm">
                    <div class="flex justify-between gap-4"><span class="text-white/60">Subtotal</span><span class="font-semibold">₦{{ number_format($this->subtotalMinor / 100, 2) }}</span></div>
                    <div class="flex justify-between gap-4"><span class="text-white/60">Delivery</span><span class="text-right text-white/75">Calculated at checkout</span></div>
                </div>
                <div class="mt-6 flex items-end justify-between gap-4 border-t border-white/15 pt-5">
                    <span class="font-semibold">Estimated total</span>
                    <span class="text-2xl font-semibold">₦{{ number_format($this->subtotalMinor / 100, 2) }}</span>
                </div>
                <flux:button disabled variant="primary" class="mt-6 w-full">Checkout comes next</flux:button>
                <p class="mt-4 text-xs leading-5 text-white/50">Stock is confirmed again before payment. Items in your bag are not reserved yet.</p>
            </aside>
        </div>
    @endif
</div>
