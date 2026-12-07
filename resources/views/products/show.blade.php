<x-layouts::marketplace
    :title="$product->name.' by '.$product->designerProfile->brand_name"
    :description="$product->formattedPriceRange().'. '.$product->description"
    :image="$product->images->isNotEmpty() ? asset('storage/'.$product->images->first()->path) : null"
    type="product"
    :canonical="route('products.show', $product)"
    :structured-data="app(\App\Services\StructuredData::class)->product($product)"
>
        <div class="mx-auto max-w-7xl px-5 py-8 sm:px-8 lg:py-14">
            <div class="mb-7 text-sm text-black/60"><a href="{{ route('designers.show', $product->designerProfile) }}" class="font-semibold text-asonex-emerald">{{ $product->designerProfile->brand_name }}</a> / {{ $product->category->name }}</div>
            <div class="grid gap-10 lg:grid-cols-[1.2fr_0.8fr] lg:gap-14">
                <div
                    x-data="{ activeImage: 0, imageCount: {{ $product->images->count() }}, previous() { this.activeImage = (this.activeImage - 1 + this.imageCount) % this.imageCount }, next() { this.activeImage = (this.activeImage + 1) % this.imageCount } }"
                    @keydown.left.prevent="imageCount > 1 && previous()"
                    @keydown.right.prevent="imageCount > 1 && next()"
                    class="min-w-0"
                    role="group"
                    tabindex="0"
                    aria-label="Product image gallery"
                >
                    <div class="relative aspect-[3/4] overflow-hidden rounded-3xl bg-[#ebe5dd] sm:aspect-[4/5]">
                        @forelse ($product->images as $image)
                            <img
                                x-show="activeImage === {{ $loop->index }}"
                                x-transition.opacity.duration.300ms
                                @if (! $loop->first) x-cloak @endif
                                src="{{ asset('storage/'.$image->path) }}"
                                alt="{{ $image->alt_text ?: $product->name }}"
                                class="absolute inset-0 size-full object-cover"
                            />
                        @empty
                            <div class="flex size-full items-center justify-center text-black/25"><flux:icon.photo class="size-14" /></div>
                        @endforelse

                        @if ($product->images->count() > 1)
                            <button type="button" @click="previous()" class="absolute left-3 top-1/2 flex size-11 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 shadow-md transition hover:bg-white" aria-label="Previous image"><flux:icon.chevron-left class="size-5" /></button>
                            <button type="button" @click="next()" class="absolute right-3 top-1/2 flex size-11 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 shadow-md transition hover:bg-white" aria-label="Next image"><flux:icon.chevron-right class="size-5" /></button>
                            <span class="absolute bottom-4 right-4 rounded-full bg-black/55 px-3 py-1.5 text-xs font-semibold text-white backdrop-blur"><span x-text="activeImage + 1"></span> / {{ $product->images->count() }}</span>
                        @endif
                    </div>

                    @if ($product->images->count() > 1)
                        <div class="mt-4 flex gap-3 overflow-x-auto pb-2" aria-label="Choose product image">
                            @foreach ($product->images as $image)
                                <button type="button" @click="activeImage = {{ $loop->index }}" class="size-20 shrink-0 overflow-hidden rounded-xl border-2 transition sm:size-24" :class="activeImage === {{ $loop->index }} ? 'border-asonex-emerald' : 'border-transparent opacity-65 hover:opacity-100'" aria-label="Show image {{ $loop->iteration }}">
                                    <img src="{{ asset('storage/'.$image->path) }}" alt="" class="size-full object-cover" />
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>

                <aside class="h-fit lg:sticky lg:top-36">
                    <p class="designer-eyebrow !text-asonex-wine">{{ $product->type->label() }} · {{ $product->category->name }}</p>
                    <h1 class="mt-4 font-display text-3xl break-words font-semibold leading-tight sm:text-5xl">{{ $product->name }}</h1>
                    <p class="mt-5 text-2xl font-semibold">{{ $product->formattedPriceRange() }}</p>
                    <div class="mt-3 flex flex-wrap items-center gap-x-2 gap-y-1 text-sm">
                        @if ((int) $product->reviews_count > 0)
                            <span class="font-semibold text-amber-700">★ {{ number_format((float) $product->reviews_avg_rating, 1) }}</span>
                            <span class="text-black/60">{{ number_format((int) $product->reviews_count) }} {{ Str::plural('rating', (int) $product->reviews_count) }}</span>
                        @else
                            <span class="text-black/60">No ratings yet</span>
                        @endif
                        <span aria-hidden="true" class="text-black/60">·</span>
                        <span class="text-black/60">{{ number_format((int) ($product->sold_count ?? 0)) }} sold</span>
                    </div>
                    <p class="mt-7 whitespace-pre-line text-base leading-7 text-black/65">{{ $product->description }}</p>

                    <div class="mt-8 space-y-4 border-y border-asonex-gold/20 py-6 text-sm">
                        @if ($product->materials)<div class="flex justify-between gap-5"><span class="text-black/60">Materials</span><span class="text-right font-semibold">{{ $product->materials }}</span></div>@endif
                        <div class="flex justify-between gap-5"><span class="text-black/60">Designed by</span><a href="{{ route('designers.show', $product->designerProfile) }}" class="-my-2.5 inline-flex min-h-10 items-center text-right font-semibold text-asonex-emerald">{{ $product->designerProfile->brand_name }}</a></div>
                        @if ($product->production_days)<div class="flex justify-between gap-5"><span class="text-black/60">Production time</span><span class="font-semibold">{{ $product->production_days }} days</span></div>@endif
                    </div>

                    @if ($message = $product->designerProfile->availabilityMessage())<div class="designer-notice mt-7"><p class="font-semibold">{{ $message }}</p>@if ($product->designerProfile->availability_note)<p class="mt-1">{{ $product->designerProfile->availability_note }}</p>@endif</div>@endif

                    @if (! $product->designerProfile->is_accepting_orders)
                        <button type="button" disabled class="designer-button mt-5 w-full cursor-not-allowed opacity-50">Not taking orders</button>
                    @elseif ($product->type === \App\Enums\ProductType::ReadyToWear)
                        <livewire:products.add-to-cart :product="$product" />
                    @elseif ($blocker = $product->designerProfile->customRequestBlocker())
                        <p class="designer-notice mt-5">{{ $blocker }}</p>
                    @else
                        <a href="{{ auth()->check() ? route('account.custom-requests.create',[$product->designerProfile,'product'=>$product->name]) : route('login') }}" class="mt-7 w-full designer-button">Request this made-to-order piece</a>
                    @endif
                    <div class="mt-3"><livewire:wishlist.toggle :product-id="$product->id" variant="button" /></div>
                    @if ($product->care_instructions)<div class="mt-7 designer-panel p-5"><p class="font-semibold">Care instructions</p><p class="mt-2 text-sm leading-6 text-black/60">{{ $product->care_instructions }}</p></div>@endif
                </aside>
            </div>
        </div>
</x-layouts::marketplace>
