<x-layouts::marketplace title="Shop Nigerian fashion">
    <section class="border-b border-[#e7dbcf] bg-gradient-to-r from-[#70263d] via-[#8f3a55] to-[#b26b55] text-white">
        <div class="mx-auto grid max-w-7xl gap-7 px-5 py-9 sm:px-8 md:grid-cols-[1fr_auto] md:items-center lg:py-12">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-[#f5d5a8]">Nigeria's designer marketplace</p>
                <h1 class="mt-3 max-w-2xl font-display text-4xl font-semibold leading-tight sm:text-5xl">Find your next favourite look.</h1>
                <p class="mt-3 max-w-xl text-sm leading-6 text-white/75 sm:text-base">Shop ready-made pieces or order a style made for your measurements directly from Nigerian designers.</p>
            </div>
            <div class="grid grid-cols-3 gap-2 text-center">
                <div class="rounded-2xl bg-white/10 px-4 py-4 backdrop-blur"><span class="block text-xl font-bold">Local</span><span class="mt-1 block text-[0.65rem] text-white/65">Designers</span></div>
                <div class="rounded-2xl bg-white/10 px-4 py-4 backdrop-blur"><span class="block text-xl font-bold">Easy</span><span class="mt-1 block text-[0.65rem] text-white/65">Delivery</span></div>
                <div class="rounded-2xl bg-white/10 px-4 py-4 backdrop-blur"><span class="block text-xl font-bold">Secure</span><span class="mt-1 block text-[0.65rem] text-white/65">Shopping</span></div>
            </div>
        </div>
    </section>

    <section class="border-b border-black/10 bg-white">
        <div class="mx-auto grid max-w-7xl grid-cols-2 gap-px bg-black/10 sm:grid-cols-4">
            <a href="{{ route('home', ['type' => 'ready_to_wear']) }}" class="bg-white px-5 py-5 transition hover:bg-[#fff9f5]"><span class="flex size-9 items-center justify-center rounded-xl bg-[#f6e8e7] text-[#70263d]"><flux:icon.shopping-bag class="size-5" /></span><span class="mt-3 block text-sm font-bold">Ready-to-wear</span><span class="mt-1 block text-xs text-black/45">Shop pieces in your size</span></a>
            <a href="{{ route('home', ['type' => 'made_to_order']) }}" class="bg-white px-5 py-5 transition hover:bg-[#fff9f5]"><span class="flex size-9 items-center justify-center rounded-xl bg-[#f4ecdf] text-[#8b5e3c]"><flux:icon.sparkles class="size-5" /></span><span class="mt-3 block text-sm font-bold">Made-to-order</span><span class="mt-1 block text-xs text-black/45">Made for your measurements</span></a>
            <a href="{{ route('home', ['sort' => 'newest']) }}" class="bg-white px-5 py-5 transition hover:bg-[#fff9f5]"><span class="flex size-9 items-center justify-center rounded-xl bg-[#e7eee8] text-[#45614c]"><flux:icon.fire class="size-5" /></span><span class="mt-3 block text-sm font-bold">New arrivals</span><span class="mt-1 block text-xs text-black/45">Fresh from designer studios</span></a>
            <a href="{{ route('home', ['in_stock' => 1]) }}" class="bg-white px-5 py-5 transition hover:bg-[#fff9f5]"><span class="flex size-9 items-center justify-center rounded-xl bg-[#e8e7f2] text-[#4c456c]"><flux:icon.truck class="size-5" /></span><span class="mt-3 block text-sm font-bold">Available now</span><span class="mt-1 block text-xs text-black/45">Ready for delivery or pickup</span></a>
        </div>
    </section>

    <div class="mx-auto max-w-7xl px-5 py-8 sm:px-8 lg:py-11">
        <div class="mb-7 flex items-end justify-between gap-5">
            <div><p class="text-xs font-bold uppercase tracking-[0.16em] text-[#8b5e3c]">Explore the marketplace</p><h2 class="mt-2 font-display text-3xl font-semibold sm:text-4xl">Products from Nigerian designers</h2></div>
            <p class="hidden max-w-md text-right text-sm leading-6 text-black/50 md:block">Browse every published collection in one place. Use the filters to find the right style, size and price.</p>
        </div>

        <details class="mb-6 rounded-2xl border border-black/10 bg-white p-5 lg:hidden"><summary class="cursor-pointer font-semibold">Filter products</summary><div class="mt-6">@include('shop.partials.filters', ['prefix' => 'mobile'])</div></details>

        <div class="grid gap-8 lg:grid-cols-[17rem_1fr]">
            <aside class="hidden lg:block"><div class="sticky top-36 rounded-2xl border border-black/10 bg-white p-6 shadow-sm"><div class="mb-5 flex items-center gap-2 border-b border-black/10 pb-4"><flux:icon.adjustments-horizontal class="size-5 text-[#70263d]" /><h3 class="font-bold">Filter products</h3></div>@include('shop.partials.filters', ['prefix' => 'desktop'])</div></aside>

            <section aria-label="Products">
                <div class="mb-6 flex flex-col gap-4 rounded-2xl border border-black/10 bg-white px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <div><p class="text-sm font-semibold">{{ number_format($products->total()) }} {{ Str::plural('product', $products->total()) }}</p>@if ($filters['q'])<p class="mt-1 text-sm text-black/50">Matching “{{ $filters['q'] }}”</p>@else<p class="mt-1 text-xs text-black/45">Across all published designer stores</p>@endif</div>
                    <form action="{{ route('home') }}" method="GET" class="flex items-center gap-3">
                        @foreach (request()->except(['sort', 'page']) as $key => $value)<input type="hidden" name="{{ $key }}" value="{{ $value }}" />@endforeach
                        <label for="sort" class="text-xs font-semibold text-black/50">Sort by</label>
                        <select id="sort" name="sort" onchange="this.form.submit()" class="appearance-none rounded-xl border border-black/15 bg-white px-4 py-2.5 text-sm font-semibold"><option value="newest" @selected($filters['sort'] === 'newest')>Newest</option><option value="price_low" @selected($filters['sort'] === 'price_low')>Price: low to high</option><option value="price_high" @selected($filters['sort'] === 'price_high')>Price: high to low</option><option value="name" @selected($filters['sort'] === 'name')>Name</option></select>
                    </form>
                </div>

                @if ($products->isEmpty())
                    <div class="rounded-3xl border border-dashed border-black/15 bg-white px-6 py-20 text-center"><div class="mx-auto flex size-14 items-center justify-center rounded-full bg-[#f4ebe7] text-[#70263d]"><flux:icon.magnifying-glass class="size-7" /></div><h2 class="mt-5 font-display text-3xl font-semibold">No products match those filters</h2><p class="mt-2 text-sm text-black/50">Try another search or clear some filters.</p><a href="{{ route('home') }}" class="mt-6 inline-flex rounded-xl bg-[#211c19] px-6 py-3 text-sm font-semibold text-white">View all products</a></div>
                @else
                    <div class="grid grid-cols-2 gap-x-3 gap-y-8 sm:gap-x-5 xl:grid-cols-3">
                        @foreach ($products as $product)
                            @php
                                $stock = $product->variants->sum('stock_quantity');
                                $lowStock = $product->type === \App\Enums\ProductType::ReadyToWear && $stock > 0 && $stock <= $product->variants->sum('low_stock_threshold');
                            @endphp
                            <article class="group min-w-0 rounded-2xl bg-white pb-4 shadow-sm ring-1 ring-black/5 transition hover:-translate-y-0.5 hover:shadow-md">
                                <a href="{{ route('products.show', $product) }}" class="relative block aspect-[3/4] overflow-hidden rounded-t-2xl bg-[#e9e3db]">
                                    @if ($product->primaryImage)<img src="{{ asset('storage/'.$product->primaryImage->path) }}" alt="{{ $product->primaryImage->alt_text ?: $product->name }}" class="size-full object-cover transition duration-500 group-hover:scale-[1.035]" />@else<div class="flex size-full items-center justify-center text-black/25"><flux:icon.photo class="size-10" /></div>@endif
                                    <span class="absolute left-3 top-3 rounded-lg bg-white/95 px-2.5 py-1 text-[0.65rem] font-bold shadow-sm backdrop-blur">{{ $product->type->label() }}</span>
                                    @if ($lowStock)<span class="absolute bottom-3 left-3 rounded-lg bg-[#70263d] px-2.5 py-1 text-[0.65rem] font-bold text-white">Only {{ $stock }} left</span>@elseif ($product->type === \App\Enums\ProductType::ReadyToWear && $stock === 0)<span class="absolute bottom-3 left-3 rounded-lg bg-black/75 px-2.5 py-1 text-[0.65rem] font-bold text-white">Sold out</span>@endif
                                </a>
                                <div class="px-4 pt-4"><a href="{{ route('designers.show', $product->designerProfile) }}" class="text-[0.65rem] font-bold uppercase tracking-[0.12em] text-[#8b5e3c]">{{ $product->designerProfile->brand_name }}</a><a href="{{ route('products.show', $product) }}" class="mt-1.5 block truncate text-sm font-semibold sm:text-base">{{ $product->name }}</a><div class="mt-3 flex items-center justify-between gap-2"><span class="text-sm font-bold sm:text-base">{{ $product->formattedPrice() }}</span><span class="truncate text-[0.65rem] text-black/40 sm:text-xs">{{ $product->category->name }}</span></div></div>
                            </article>
                        @endforeach
                    </div>
                    @if ($products->hasPages())<div class="mt-12 border-t border-black/10 pt-7">{{ $products->links() }}</div>@endif
                @endif
            </section>
        </div>
    </div>
</x-layouts::marketplace>
