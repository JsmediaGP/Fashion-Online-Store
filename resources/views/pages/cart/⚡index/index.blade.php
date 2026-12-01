<div class="min-h-[60vh] bg-asonex-ivory">
    <div class="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
        @if ($this->items->isEmpty())
            <section class="mx-auto designer-panel max-w-2xl px-6 py-20 text-center">
                <div class="mx-auto flex size-16 items-center justify-center rounded-full bg-asonex-ivory text-asonex-emerald"><flux:icon.shopping-cart class="size-8" /></div>
                <h1 class="mt-6 text-2xl font-semibold text-asonex-charcoal">Your cart is empty</h1>
                <p class="mx-auto mt-3 max-w-md text-base leading-7 text-black/60">Browse ready-to-wear pieces from Nigerian designers and add your preferred size and colour.</p>
                <a href="{{ route('home') }}" class="mt-7 designer-button">Continue shopping</a>
            </section>
        @else
            <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_22rem]">
                <div class="space-y-4">
                    <header class="designer-page-header">
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                            <div>
                                <p class="designer-eyebrow">Shopping bag</p>
                                <h1 class="designer-page-title">Cart ({{ $this->totalQuantity }})</h1>
                            </div>
                            <a href="{{ route('home') }}" class="designer-action-secondary">Continue shopping</a>
                        </div>
                    </header>

                    @foreach ($this->items->groupBy(fn ($item) => $item->variant->product->designer_profile_id) as $designerItems)
                        @php
                            $designer = $designerItems->first()->variant->product->designerProfile;
                        @endphp

                        <section class="overflow-hidden designer-panel" aria-label="Items from {{ $designer->brand_name }}">
                            <div class="flex items-center justify-between border-b border-asonex-gold/20 px-4 py-3 sm:px-5">
                                <div class="flex min-w-0 items-center gap-2">
                                    <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-asonex-ivory text-asonex-emerald"><flux:icon.building-storefront class="size-4" /></span>
                                    <p class="truncate text-sm text-black/60">Seller: <a href="{{ route('designers.show', $designer) }}" class="font-semibold text-asonex-charcoal hover:text-asonex-emerald">{{ $designer->brand_name }}</a></p>
                                </div>
                                <span class="hidden items-center gap-1 text-xs font-medium text-emerald-700 sm:flex"><flux:icon.check-badge class="size-4" /> Verified designer</span>
                            </div>

                            <div class="divide-y divide-asonex-gold/15">
                                @foreach ($designerItems as $item)
                                    @php
                                        $variant = $item->variant;
                                        $product = $variant->product;
                                        $isAvailable = $variant->canAddToCart();
                                    @endphp

                                    <article wire:key="cart-item-{{ $item->id }}" wire:loading.class="opacity-60" class="p-4 transition sm:p-5">
                                        <div class="grid grid-cols-[5rem_minmax(0,1fr)] gap-4 sm:grid-cols-[7.5rem_minmax(0,1fr)_10rem] sm:gap-5">
                                            <a href="{{ route('products.show', $product) }}" class="row-span-2 aspect-square overflow-hidden rounded-xl bg-asonex-ivory sm:row-span-1">
                                                @if ($product->primaryImage)
                                                    <img src="{{ asset('storage/'.$product->primaryImage->path) }}" alt="{{ $product->primaryImage->alt_text ?: $product->name }}" class="size-full object-cover transition duration-300 hover:scale-[1.03]" />
                                                @else
                                                    <span class="flex size-full items-center justify-center text-black/20"><flux:icon.photo class="size-8" /></span>
                                                @endif
                                            </a>

                                            <div class="min-w-0">
                                                <a href="{{ route('products.show', $product) }}" class="block text-base font-medium leading-6 text-asonex-charcoal hover:text-asonex-emerald sm:text-lg">{{ $product->name }}</a>
                                                <p class="mt-1 text-sm text-black/60">{{ $product->category->name }}</p>
                                                <p aria-label="Size {{ $variant->size }}" class="mt-2 text-sm text-black/60">Size: <span class="font-medium text-asonex-charcoal">{{ $variant->size }}</span> &nbsp;|&nbsp; Colour: <span class="font-medium text-asonex-charcoal">{{ $variant->color_name }}</span></p>
                                                <p class="mt-2 flex items-center gap-1.5 text-sm {{ $isAvailable ? 'text-emerald-700' : 'font-semibold text-red-600' }}">
                                                    @if ($isAvailable)<flux:icon.check-circle class="size-4" /> In stock @else<flux:icon.exclamation-circle class="size-4" /> This option is no longer available @endif
                                                </p>
                                            </div>

                                            <div class="col-start-2 text-left sm:col-start-3 sm:row-start-1 sm:text-right">
                                                <p class="text-lg font-bold text-asonex-charcoal">₦{{ number_format($item->subtotalMinor() / 100, 2) }}</p>
                                                @if ($item->quantity > 1)<p class="mt-1 text-sm text-black/60">₦{{ number_format($variant->effectivePriceMinor() / 100, 2) }} each</p>@endif
                                            </div>
                                        </div>

                                        <div class="mt-4 flex items-center justify-between gap-4 sm:ml-[8.75rem]">
                                            <button wire:click="remove({{ $item->id }})" wire:loading.attr="disabled" wire:confirm="Remove this item from your cart?" type="button" class="inline-flex min-h-11 items-center gap-2 rounded-lg px-2 text-sm font-bold text-asonex-emerald transition hover:bg-asonex-ivory disabled:opacity-50">
                                                <flux:icon.trash class="size-5" /> Remove
                                            </button>

                                            <div class="flex items-center gap-3">
                                                <button wire:click="decrease({{ $item->id }})" wire:loading.attr="disabled" type="button" class="flex size-11 items-center justify-center rounded-xl bg-asonex-emerald text-xl font-medium text-white shadow-sm transition hover:bg-[#082F24] disabled:cursor-wait disabled:opacity-50" aria-label="Decrease quantity">−</button>
                                                <span class="min-w-5 text-center text-base font-semibold tabular-nums" aria-label="Quantity">{{ $item->quantity }}</span>
                                                <button wire:click="increase({{ $item->id }})" wire:loading.attr="disabled" type="button" class="flex size-11 items-center justify-center rounded-xl bg-asonex-emerald text-xl font-medium text-white shadow-sm transition hover:bg-[#082F24] disabled:cursor-not-allowed disabled:bg-black/15 disabled:shadow-none" aria-label="Increase quantity" @disabled(! $isAvailable || $item->quantity >= $variant->stock_quantity)>+</button>
                                            </div>
                                        </div>
                                    </article>
                                @endforeach
                            </div>
                        </section>
                    @endforeach
                </div>

                <aside class="overflow-hidden designer-panel lg:sticky lg:top-36">
                    <div class="border-b border-asonex-gold/20 px-5 py-4">
                        <h2 class="designer-section-title !text-lg">Cart summary</h2>
                    </div>

                    <div class="border-b border-asonex-gold/20 px-5 py-5">
                        <div class="flex items-center justify-between gap-4">
                            <span class="text-base text-black/65">Subtotal</span>
                            <span class="text-xl font-bold text-asonex-charcoal">₦{{ number_format($this->subtotalMinor / 100, 2) }}</span>
                        </div>
                        <p class="mt-3 text-sm leading-5 text-black/60">Delivery fees are not included yet.</p>
                    </div>

                    <div class="p-5">
                        <a href="{{ route('checkout.index') }}" class="w-full designer-button">Checkout (₦{{ number_format($this->subtotalMinor / 100, 2) }})</a>
                        <p class="mt-3 text-center text-sm text-black/60">Delivery or pickup is selected at checkout.</p>
                    </div>
                </aside>
            </div>

            <div class="designer-panel mt-5 grid gap-3 px-5 py-4 text-sm text-black/60 sm:grid-cols-3">
                <p class="flex items-center gap-2"><flux:icon.shield-check class="size-5 text-emerald-700" /><span><strong class="text-asonex-charcoal">Secure shopping</strong><br>Protected account details</span></p>
                <p class="flex items-center gap-2"><flux:icon.truck class="size-5 text-asonex-wine" /><span><strong class="text-asonex-charcoal">Flexible fulfilment</strong><br>Delivery or pickup</span></p>
                <p class="flex items-center gap-2"><flux:icon.credit-card class="size-5 text-asonex-emerald" /><span><strong class="text-asonex-charcoal">Easy payment</strong><br>Pay securely at checkout</span></p>
            </div>
        @endif
    </div>
</div>
