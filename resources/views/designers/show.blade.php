<x-layouts::marketplace :title="$designerProfile->brand_name">
            <div class="relative h-[20rem] overflow-hidden bg-[#201c1a] sm:h-[28rem]">
                @if ($designerProfile->cover_image_path)
                    <img src="{{ asset('storage/'.$designerProfile->cover_image_path) }}" alt="{{ $designerProfile->brand_name }} cover" class="size-full object-cover" />
                    <div class="absolute inset-0 bg-linear-to-t from-black/70 via-black/15 to-transparent"></div>
                @endif
                <div class="absolute inset-x-0 bottom-0 mx-auto max-w-7xl px-5 pb-8 text-white sm:px-8 sm:pb-12">
                    <div class="flex items-end gap-5">
                        <div class="size-24 shrink-0 overflow-hidden rounded-2xl border-4 border-white bg-[#f2ece4] sm:size-32">
                            <img src="{{ asset('storage/'.$designerProfile->logo_path) }}" alt="{{ $designerProfile->brand_name }} logo" class="size-full object-cover" />
                        </div>
                        <div class="pb-1">
                            <p class="text-sm font-bold uppercase tracking-[0.16em] text-[#e5c28d]">Verified Nigerian designer</p>
                            <h1 class="mt-2 font-display text-4xl font-semibold sm:text-6xl">{{ $designerProfile->brand_name }}</h1>
                            <p class="mt-2 text-sm text-white/75">{{ $designerProfile->city }}, {{ $designerProfile->state }}@if($designerProfile->reviews_count) · <span class="text-amber-300">★ {{ number_format((float) $designerProfile->reviews_avg_rating, 1) }}</span> from {{ $designerProfile->reviews_count }} verified {{ Str::plural('order', $designerProfile->reviews_count) }}@endif</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mx-auto grid max-w-7xl gap-12 px-5 py-12 sm:px-8 lg:grid-cols-[1fr_21rem] lg:py-16">
                <div>
                    <p class="text-sm font-bold uppercase tracking-[0.16em] text-[#8b5e3c]">About the brand</p>
                    <p class="mt-5 max-w-3xl font-display text-2xl leading-relaxed text-[#332b27] sm:text-3xl">{{ $designerProfile->bio }}</p>

                    <div class="mt-10 flex flex-wrap gap-2">
                        @foreach ($designerProfile->categories as $category)
                            <span class="rounded-full border border-black/15 bg-white px-4 py-2 text-sm font-medium">{{ $category }}</span>
                        @endforeach
                    </div>

                    <section class="mt-14 border-t border-black/10 pt-10">
                        <div class="flex items-end justify-between gap-4">
                            <div><p class="text-sm font-bold uppercase tracking-[0.16em] text-[#8b5e3c]">Collection</p><h2 class="mt-2 font-display text-3xl font-semibold">Ready-to-wear pieces</h2></div>
                            <span class="text-sm text-black/50">{{ $designerProfile->products->count() }} approved {{ Str::plural('piece', $designerProfile->products->count()) }}</span>
                        </div>
                        @if ($designerProfile->products->isEmpty())
                            <div class="mt-7 rounded-2xl border border-dashed border-black/15 px-6 py-12 text-center text-sm text-black/50">The designer's first collection is being prepared.</div>
                        @else
                            <div class="mt-7 grid grid-cols-2 gap-4 sm:grid-cols-3">
                                @foreach ($designerProfile->products as $product)
                                    <a href="{{ route('products.show', $product) }}" class="group">
                                        <div class="aspect-[3/4] overflow-hidden rounded-2xl bg-[#ebe5dd]">@if ($product->primaryImage)<img src="{{ asset('storage/'.$product->primaryImage->path) }}" alt="{{ $product->name }}" class="size-full object-cover transition duration-500 group-hover:scale-[1.03]" />@endif</div>
                                        <p class="mt-3 font-semibold">{{ $product->name }}</p><p class="mt-1 text-sm text-black/55">{{ $product->formattedPrice() }}</p>
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </section>

                    <section class="mt-14 border-t border-black/10 pt-10">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between"><div><p class="text-sm font-bold uppercase tracking-[0.16em] text-[#8b5e3c]">Verified customers</p><h2 class="mt-2 font-display text-3xl font-semibold">Designer ratings</h2></div>@if($designerProfile->reviews_count)<p class="text-sm font-semibold"><span class="text-amber-500">★ {{ number_format((float) $designerProfile->reviews_avg_rating, 1) }}</span> · {{ $designerProfile->reviews_count }} {{ Str::plural('rating', $designerProfile->reviews_count) }}</p>@endif</div>
                        @if ($designerProfile->reviews->isEmpty())
                            <div class="mt-7 rounded-2xl border border-dashed border-black/15 px-6 py-10 text-center text-sm text-black/50">Verified customer ratings will appear after completed orders.</div>
                        @else
                            <div class="mt-7 grid gap-4 sm:grid-cols-2">
                                @foreach ($designerProfile->reviews as $review)
                                    <article class="rounded-2xl border border-black/10 bg-white p-5"><div class="flex items-start justify-between gap-4"><div><p class="font-semibold">{{ $review->user->name }}</p><p class="mt-1 text-xs text-black/40">Verified purchase · {{ $review->published_at->format('d M Y') }}</p></div><p class="shrink-0 text-amber-500">{{ str_repeat('★', $review->rating) }}<span class="text-black/10">{{ str_repeat('★', 5 - $review->rating) }}</span></p></div>@if($review->comment)<p class="mt-4 text-sm leading-6 text-black/60">{{ $review->comment }}</p>@endif</article>
                                @endforeach
                            </div>
                        @endif
                    </section>
                </div>

                <aside class="h-fit rounded-3xl bg-white p-6 shadow-sm ring-1 ring-black/5 lg:sticky lg:top-8">
                    <h2 class="font-display text-2xl font-semibold">Work with this designer</h2>
                    <div class="mt-6 space-y-4 text-sm">
                        @if ($designerProfile->offers_ready_to_wear)<div class="flex justify-between gap-4"><span class="text-black/55">Ready-to-wear</span><span class="font-semibold">Available</span></div>@endif
                        @if ($designerProfile->offers_custom_orders)<div class="flex justify-between gap-4"><span class="text-black/55">Custom orders</span><span class="font-semibold">Available</span></div>@endif
                        @if ($designerProfile->turnaround_min_days)<div class="flex justify-between gap-4"><span class="text-black/55">Turnaround</span><span class="font-semibold">{{ $designerProfile->turnaround_min_days }}–{{ $designerProfile->turnaround_max_days }} days</span></div>@endif
                        <div class="flex justify-between gap-4"><span class="text-black/55">Fulfilment</span><span class="text-right font-semibold">{{ collect([$designerProfile->delivery_available ? 'Delivery' : null, $designerProfile->pickup_available ? 'Pickup' : null])->filter()->join(' & ') }}</span></div>
                    </div>
                    <button disabled class="mt-7 w-full rounded-xl bg-[#201c1a] px-4 py-3 text-sm font-semibold text-white opacity-50">Custom requests coming soon</button>
                    <div class="mt-6 border-t border-black/10 pt-5 text-sm leading-6 text-black/55">
                        @if ($designerProfile->instagram_handle)<p>Instagram: {{ $designerProfile->instagram_handle }}</p>@endif
                        @if ($designerProfile->website_url)<a href="{{ $designerProfile->website_url }}" rel="nofollow noopener" target="_blank" class="font-semibold text-[#70263d]">Visit website</a>@endif
                    </div>
                </aside>
            </div>
</x-layouts::marketplace>
