<div class="min-h-[60vh] bg-[#f1f1f2]">
    <div class="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
        @if ($this->items->isEmpty())
            <section class="mx-auto max-w-2xl rounded-md bg-white px-6 py-20 text-center shadow-sm">
                <div class="mx-auto flex size-16 items-center justify-center rounded-full bg-[#f7ecef] text-[#70263d]"><flux:icon.shopping-cart class="size-8" /></div>
                <h1 class="mt-6 text-2xl font-semibold text-[#211c19]">Your cart is empty</h1>
                <p class="mx-auto mt-3 max-w-md text-base leading-7 text-black/55">Browse ready-to-wear pieces from Nigerian designers and add your preferred size and colour.</p>
                <a href="{{ route('home') }}" class="mt-7 inline-flex rounded-md bg-[#70263d] px-8 py-3 text-sm font-bold uppercase text-white shadow-sm transition hover:bg-[#5d1f34]">Continue shopping</a>
            </section>
        @else
            <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_22rem]">
                <div class="space-y-4">
                    <div class="flex items-center justify-between rounded-md bg-white px-4 py-4 shadow-sm sm:px-5">
                        <h1 class="text-xl font-semibold text-[#211c19]">Cart ({{ $this->totalQuantity }})</h1>
                        <a href="{{ route('home') }}" class="text-sm font-bold uppercase text-[#70263d] transition hover:text-[#501a2c]">Continue shopping</a>
                    </div>

                    @foreach ($this->items->groupBy(fn ($item) => $item->variant->product->designer_profile_id) as $designerItems)
                        @php
                            $designer = $designerItems->first()->variant->product->designerProfile;
                        @endphp

                        <section class="overflow-hidden rounded-md bg-white shadow-sm" aria-label="Items from {{ $designer->brand_name }}">
                            <div class="flex items-center justify-between border-b border-black/10 px-4 py-3 sm:px-5">
                                <div class="flex min-w-0 items-center gap-2">
                                    <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-[#f7ecef] text-[#70263d]"><flux:icon.building-storefront class="size-4" /></span>
                                    <p class="truncate text-sm text-black/55">Seller: <a href="{{ route('designers.show', $designer) }}" class="font-semibold text-[#211c19] hover:text-[#70263d]">{{ $designer->brand_name }}</a></p>
                                </div>
                                <span class="hidden items-center gap-1 text-xs font-medium text-[#487451] sm:flex"><flux:icon.check-badge class="size-4" /> Verified designer</span>
                            </div>

                            <div class="divide-y divide-black/10">
                                @foreach ($designerItems as $item)
                                    @php
                                        $variant = $item->variant;
                                        $product = $variant->product;
                                        $isAvailable = $variant->canAddToCart();
                                    @endphp

                                    <article wire:key="cart-item-{{ $item->id }}" wire:loading.class="opacity-60" class="p-4 transition sm:p-5">
                                        <div class="grid grid-cols-[6rem_minmax(0,1fr)] gap-4 sm:grid-cols-[7.5rem_minmax(0,1fr)_10rem] sm:gap-5">
                                            <a href="{{ route('products.show', $product) }}" class="row-span-2 aspect-square overflow-hidden rounded bg-[#eee9e3] sm:row-span-1">
                                                @if ($product->primaryImage)
                                                    <img src="{{ asset('storage/'.$product->primaryImage->path) }}" alt="{{ $product->primaryImage->alt_text ?: $product->name }}" class="size-full object-cover transition duration-300 hover:scale-[1.03]" />
                                                @else
                                                    <span class="flex size-full items-center justify-center text-black/20"><flux:icon.photo class="size-8" /></span>
                                                @endif
                                            </a>

                                            <div class="min-w-0">
                                                <a href="{{ route('products.show', $product) }}" class="block text-base font-medium leading-6 text-[#211c19] hover:text-[#70263d] sm:text-lg">{{ $product->name }}</a>
                                                <p class="mt-1 text-sm text-black/50">{{ $product->category->name }}</p>
                                                <p aria-label="Size {{ $variant->size }}" class="mt-2 text-sm text-black/55">Size: <span class="font-medium text-[#211c19]">{{ $variant->size }}</span> &nbsp;|&nbsp; Colour: <span class="font-medium text-[#211c19]">{{ $variant->color_name }}</span></p>
                                                <p class="mt-2 flex items-center gap-1.5 text-sm {{ $isAvailable ? 'text-[#487451]' : 'font-semibold text-red-600' }}">
                                                    @if ($isAvailable)<flux:icon.check-circle class="size-4" /> In stock @else<flux:icon.exclamation-circle class="size-4" /> This option is no longer available @endif
                                                </p>
                                            </div>

                                            <div class="col-start-2 text-left sm:col-start-3 sm:row-start-1 sm:text-right">
                                                <p class="text-lg font-bold text-[#211c19]">₦{{ number_format($item->subtotalMinor() / 100, 2) }}</p>
                                                @if ($item->quantity > 1)<p class="mt-1 text-sm text-black/45">₦{{ number_format($variant->effectivePriceMinor() / 100, 2) }} each</p>@endif
                                            </div>
                                        </div>

                                        <div class="mt-4 flex items-center justify-between gap-4 sm:ml-[8.75rem]">
                                            <button wire:click="remove({{ $item->id }})" wire:loading.attr="disabled" wire:confirm="Remove this item from your cart?" type="button" class="inline-flex items-center gap-2 rounded px-2 py-2 text-sm font-bold uppercase text-[#70263d] transition hover:bg-[#f8eeee] disabled:opacity-50">
                                                <flux:icon.trash class="size-5" /> Remove
                                            </button>

                                            <div class="flex items-center gap-3">
                                                <button wire:click="decrease({{ $item->id }})" wire:loading.attr="disabled" type="button" class="flex size-9 items-center justify-center rounded bg-[#70263d] text-xl font-medium text-white shadow-sm transition hover:bg-[#5d1f34] disabled:cursor-wait disabled:opacity-50" aria-label="Decrease quantity">−</button>
                                                <span class="min-w-5 text-center text-base font-semibold tabular-nums" aria-label="Quantity">{{ $item->quantity }}</span>
                                                <button wire:click="increase({{ $item->id }})" wire:loading.attr="disabled" type="button" class="flex size-9 items-center justify-center rounded bg-[#70263d] text-xl font-medium text-white shadow-sm transition hover:bg-[#5d1f34] disabled:cursor-not-allowed disabled:bg-black/15 disabled:shadow-none" aria-label="Increase quantity" @disabled(! $isAvailable || $item->quantity >= $variant->stock_quantity)>+</button>
                                            </div>
                                        </div>
                                    </article>
                                @endforeach
                            </div>
                        </section>
                    @endforeach
                </div>

                <aside class="overflow-hidden rounded-md bg-white shadow-sm lg:sticky lg:top-36">
                    <div class="border-b border-black/10 px-5 py-4">
                        <h2 class="text-sm font-semibold uppercase text-[#211c19]">Cart summary</h2>
                    </div>

                    <div class="border-b border-black/10 px-5 py-5">
                        <div class="flex items-center justify-between gap-4">
                            <span class="text-base text-black/65">Subtotal</span>
                            <span class="text-xl font-bold text-[#211c19]">₦{{ number_format($this->subtotalMinor / 100, 2) }}</span>
                        </div>
                        <p class="mt-3 text-sm leading-5 text-black/50">Delivery fees are not included yet.</p>
                    </div>

                    <div class="p-5">
                        <a href="{{ route('checkout.index') }}" class="block w-full rounded bg-[#70263d] px-5 py-3.5 text-center text-sm font-bold uppercase text-white shadow-sm transition hover:bg-[#5d1f34]">Checkout (₦{{ number_format($this->subtotalMinor / 100, 2) }})</a>
                        <p class="mt-3 text-center text-sm text-black/45">Delivery or pickup is selected at checkout.</p>
                    </div>
                </aside>
            </div>

            <div class="mt-5 grid gap-3 rounded-md bg-white px-5 py-4 text-sm text-black/60 shadow-sm sm:grid-cols-3">
                <p class="flex items-center gap-2"><flux:icon.shield-check class="size-5 text-[#487451]" /><span><strong class="text-[#211c19]">Secure shopping</strong><br>Protected account details</span></p>
                <p class="flex items-center gap-2"><flux:icon.truck class="size-5 text-[#8b5e3c]" /><span><strong class="text-[#211c19]">Flexible fulfilment</strong><br>Delivery or pickup</span></p>
                <p class="flex items-center gap-2"><flux:icon.credit-card class="size-5 text-[#70263d]" /><span><strong class="text-[#211c19]">Easy payment</strong><br>Pay securely at checkout</span></p>
            </div>
        @endif
    </div>
</div>
