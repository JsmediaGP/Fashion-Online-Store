<x-layouts::marketplace
    :title="$designerProfile->brand_name.' - Nigerian fashion designer'.($designerProfile->city ? ' in '.$designerProfile->city : '')"
    :description="$designerProfile->bio ?: 'Shop ready-to-wear and made-to-order pieces from '.$designerProfile->brand_name.' on Asonex.'"
    :image="($designerProfile->cover_image_path ?? $designerProfile->logo_path) ? asset('storage/'.($designerProfile->cover_image_path ?? $designerProfile->logo_path)) : null"
    type="profile"
    :canonical="route('designers.show', $designerProfile)"
    :structured-data="app(\App\Services\StructuredData::class)->designer($designerProfile)"
>
            <div class="relative h-[20rem] overflow-hidden bg-asonex-charcoal sm:h-[28rem]">
                @if ($designerProfile->cover_image_path)
                    <img src="{{ asset('storage/'.$designerProfile->cover_image_path) }}" alt="{{ $designerProfile->brand_name }} cover" class="size-full object-cover" />
                    <div class="absolute inset-0 bg-linear-to-t from-black/90 via-black/50 to-black/10"></div>
                @endif
                <div class="absolute inset-x-0 bottom-0 mx-auto max-w-7xl px-5 pb-8 text-white sm:px-8 sm:pb-12">
                    <div class="flex items-end gap-4 sm:gap-5">
                        <div class="size-20 shrink-0 overflow-hidden rounded-2xl border-4 border-white bg-asonex-ivory sm:size-32">
                            <img src="{{ asset('storage/'.$designerProfile->logo_path) }}" alt="{{ $designerProfile->brand_name }} logo" class="size-full object-cover" />
                        </div>
                        <div class="min-w-0 pb-1">
                            <p class="text-xs font-bold uppercase tracking-[0.12em] text-asonex-gold sm:text-sm sm:tracking-[0.16em]">Verified Nigerian designer
                                @if ($designerProfile->application?->hasCheckedRegistration())
                                    <span class="text-white/60">·</span> <span data-test="registered-business">Registered business</span>
                                @endif
                            </p>
                            <h1 class="mt-2 font-display text-2xl font-semibold break-words sm:text-5xl lg:text-6xl">{{ $designerProfile->brand_name }}</h1>
                            <p class="mt-2 text-sm text-white/75">{{ $designerProfile->city }}, {{ $designerProfile->state }}@if($designerProfile->reviews_count) · <span class="text-amber-300">★ {{ number_format((float) $designerProfile->reviews_avg_rating, 1) }}</span> from {{ $designerProfile->reviews_count }} verified {{ Str::plural('order', $designerProfile->reviews_count) }}@endif</p>
                        </div>
                    </div>
                </div>
            </div>

            @if (session('status'))<div class="mx-auto max-w-7xl px-5 pt-6 sm:px-8"><div role="status" class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-900">{{ session('status') }}</div></div>@endif
            <div class="mx-auto grid max-w-7xl gap-10 px-5 py-8 sm:px-8 sm:py-12 lg:grid-cols-[minmax(0,1fr)_21rem] lg:grid-rows-[auto_1fr] lg:gap-x-12 lg:gap-y-14 lg:py-16">
                <div class="order-1 lg:col-start-1 lg:row-start-1">
                    <p class="designer-eyebrow !text-asonex-wine">About the brand</p>
                    <p class="mt-5 max-w-3xl font-display text-xl leading-relaxed text-asonex-charcoal sm:text-3xl">{{ $designerProfile->bio }}</p>

                    <div class="mt-10 flex flex-wrap gap-2">
                        @foreach ($designerProfile->categories as $category)
                            <span class="rounded-full border border-black/15 bg-white px-4 py-2 text-sm font-medium">{{ $category }}</span>
                        @endforeach
                    </div>
                </div>

                <div class="order-3 lg:col-start-1 lg:row-start-2">
                    <section class="border-t border-asonex-gold/20 pt-10">
                        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between sm:gap-4">
                            <div><p class="designer-eyebrow !text-asonex-wine">Collection</p><h2 class="mt-2 font-display text-3xl font-semibold">Ready-to-wear pieces</h2></div>
                            <span class="text-sm text-black/60">{{ $designerProfile->products->count() }} approved {{ Str::plural('piece', $designerProfile->products->count()) }}</span>
                        </div>
                        @if ($designerProfile->products->isEmpty())
                            <div class="mt-7 rounded-[1.5rem] border border-dashed border-asonex-gold/40 px-6 py-12 text-center text-sm text-black/60">The designer's first collection is being prepared.</div>
                        @else
                            <div class="mt-7 grid grid-cols-1 gap-3 min-[360px]:grid-cols-2 sm:gap-4 md:grid-cols-3 lg:grid-cols-2 xl:grid-cols-3">
                                @foreach ($designerProfile->products as $product)
                                    <x-product-card :product="$product" />
                                @endforeach
                            </div>
                        @endif
                    </section>

                    <section class="mt-14 border-t border-asonex-gold/20 pt-10">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between"><div><p class="designer-eyebrow !text-asonex-wine">Verified customers</p><h2 class="mt-2 font-display text-3xl font-semibold">Designer ratings</h2></div>@if($designerProfile->reviews_count)<p class="text-sm font-semibold"><span class="text-amber-700">★ {{ number_format((float) $designerProfile->reviews_avg_rating, 1) }}</span> · {{ $designerProfile->reviews_count }} {{ Str::plural('rating', $designerProfile->reviews_count) }}</p>@endif</div>
                        @if ($designerProfile->reviews->isEmpty())
                            <div class="mt-7 rounded-[1.5rem] border border-dashed border-asonex-gold/40 px-6 py-10 text-center text-sm text-black/60">Verified customer ratings will appear after completed orders.</div>
                        @else
                            <div class="mt-7 grid gap-4 sm:grid-cols-2">
                                @foreach ($designerProfile->reviews as $review)
                                    <article class="designer-panel p-5"><div class="flex items-start justify-between gap-4"><div><p class="font-semibold">{{ $review->user->name }}</p><p class="mt-1 text-xs text-black/60">Verified purchase · {{ $review->published_at->format('d M Y') }}</p></div><p class="shrink-0 text-amber-700">{{ str_repeat('★', $review->rating) }}<span class="text-black/10">{{ str_repeat('★', 5 - $review->rating) }}</span></p></div>@if($review->comment)<p class="mt-4 text-sm leading-6 text-black/60">{{ $review->comment }}</p>@endif</article>
                                @endforeach
                            </div>
                        @endif
                    </section>
                </div>

                <aside class="order-2 h-fit designer-panel p-6 lg:sticky lg:top-36 lg:col-start-2 lg:row-span-2 lg:row-start-1 lg:self-start">
                    <h2 class="font-display text-2xl font-semibold">Work with this designer</h2>
                    <div class="mt-6 space-y-4 text-sm">
                        @if ($designerProfile->offers_ready_to_wear)<div class="flex justify-between gap-4"><span class="text-black/60">Ready-to-wear</span><span class="font-semibold">{{ $designerProfile->is_accepting_orders ? 'Available' : 'Paused' }}</span></div>@endif
                        @if ($designerProfile->offers_custom_orders)<div class="flex justify-between gap-4"><span class="text-black/60">Custom orders</span><span class="font-semibold">{{ $designerProfile->customRequestBlocker() === null ? 'Available' : 'Closed for now' }}</span></div>@endif
                        @if ($designerProfile->turnaround_min_days)<div class="flex justify-between gap-4"><span class="text-black/60">Turnaround</span><span class="font-semibold">{{ $designerProfile->turnaround_min_days }}–{{ $designerProfile->turnaround_max_days }} days</span></div>@endif
                        <div class="flex justify-between gap-4"><span class="text-black/60">Fulfilment</span><span class="text-right font-semibold">{{ collect([$designerProfile->delivery_available ? 'Delivery' : null, $designerProfile->pickup_available ? 'Pickup' : null])->filter()->join(' & ') }}</span></div>
                    </div>
                    @if ($message = $designerProfile->availabilityMessage())<div class="designer-notice mt-5"><p class="font-semibold">{{ $message }}</p>@if ($designerProfile->availability_note)<p class="mt-1">{{ $designerProfile->availability_note }}</p>@endif</div>@endif
                    @php($requestBlocker = $designerProfile->customRequestBlocker())
                    @if ($designerProfile->offers_custom_orders && $requestBlocker !== null && $designerProfile->availabilityMessage() === null)<p class="designer-notice mt-7">{{ $requestBlocker }}</p>@endif
                    @if($designerProfile->offers_custom_orders && $requestBlocker === null)<a href="{{ auth()->check() ? route('account.custom-requests.create',$designerProfile) : route('login',['redirect'=>route('account.custom-requests.create',$designerProfile)]) }}" class="mt-7 w-full designer-button">Request a custom piece</a>@endif
                    <div class="mt-6 border-t border-asonex-gold/20 pt-5 text-sm leading-6 text-black/60">
                        @if ($designerProfile->instagram_handle)<p>Instagram: {{ $designerProfile->instagram_handle }}</p>@endif
                        @if ($designerProfile->website_url)<a href="{{ $designerProfile->website_url }}" rel="nofollow noopener" target="_blank" class="font-semibold text-asonex-emerald">Visit website</a>@endif
                    </div>
                </aside>
            </div>
</x-layouts::marketplace>
