<x-layouts::marketplace
    :title="$seo['title']"
    :description="$seo['description']"
    :canonical="$seo['canonical']"
    :indexable="$seo['indexable']"
    :structured-data="$seo['structured_data']"
>
    <section class="border-b border-asonex-gold/25 bg-linear-to-br from-asonex-emerald via-[#0F5A43] to-asonex-charcoal text-white">
        <div class="mx-auto grid max-w-7xl gap-7 px-5 py-9 sm:px-8 md:grid-cols-[1fr_auto] md:items-center lg:py-12">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-asonex-gold">Nigeria's designer marketplace</p>
                <h1 class="mt-3 max-w-2xl font-display text-3xl font-semibold leading-tight sm:text-5xl">Find your next favourite look.</h1>
                <p class="mt-3 max-w-xl text-sm leading-6 text-white/75 sm:text-base">Shop ready-made pieces or order a style made for your measurements directly from Nigerian designers.</p>
            </div>
            <div class="grid grid-cols-3 gap-2 text-center">
                <div class="rounded-2xl bg-white/10 px-2 py-4 sm:px-4 backdrop-blur"><span class="block text-lg font-bold sm:text-xl">Local</span><span class="mt-1 block text-[0.7rem] text-white/75">Designers</span></div>
                <div class="rounded-2xl bg-white/10 px-2 py-4 sm:px-4 backdrop-blur"><span class="block text-lg font-bold sm:text-xl">Easy</span><span class="mt-1 block text-[0.7rem] text-white/75">Delivery</span></div>
                <div class="rounded-2xl bg-white/10 px-2 py-4 sm:px-4 backdrop-blur"><span class="block text-lg font-bold sm:text-xl">Secure</span><span class="mt-1 block text-[0.7rem] text-white/75">Shopping</span></div>
            </div>
        </div>
    </section>

    <section class="border-b border-asonex-gold/20 bg-white">
        <div class="mx-auto grid max-w-7xl grid-cols-2 gap-px bg-black/10 sm:grid-cols-4">
            <a href="{{ route('home', ['type' => 'ready_to_wear']) }}" class="bg-white px-4 py-5 text-center transition hover:bg-asonex-ivory sm:px-5"><span class="mx-auto flex size-9 items-center justify-center rounded-xl bg-asonex-emerald/10 text-asonex-emerald"><flux:icon.shopping-bag class="size-5" /></span><span class="mt-3 block text-sm font-bold">Ready-to-wear</span><span class="mt-1 block text-xs text-black/60">Shop pieces in your size</span></a>
            <a href="{{ route('home', ['type' => 'made_to_order']) }}" class="bg-white px-4 py-5 text-center transition hover:bg-asonex-ivory sm:px-5"><span class="mx-auto flex size-9 items-center justify-center rounded-xl bg-asonex-gold/15 text-asonex-wine"><flux:icon.sparkles class="size-5" /></span><span class="mt-3 block text-sm font-bold">Made-to-order</span><span class="mt-1 block text-xs text-black/60">Made for your measurements</span></a>
            <a href="{{ route('home', ['sort' => 'newest']) }}" class="bg-white px-4 py-5 text-center transition hover:bg-asonex-ivory sm:px-5"><span class="mx-auto flex size-9 items-center justify-center rounded-xl bg-asonex-wine/10 text-asonex-wine"><flux:icon.fire class="size-5" /></span><span class="mt-3 block text-sm font-bold">New arrivals</span><span class="mt-1 block text-xs text-black/60">Fresh from designer studios</span></a>
            <a href="{{ route('home', ['in_stock' => 1]) }}" class="bg-white px-4 py-5 text-center transition hover:bg-asonex-ivory sm:px-5"><span class="mx-auto flex size-9 items-center justify-center rounded-xl bg-asonex-charcoal/10 text-asonex-charcoal"><flux:icon.truck class="size-5" /></span><span class="mt-3 block text-sm font-bold">Available now</span><span class="mt-1 block text-xs text-black/60">Ready for delivery or pickup</span></a>
        </div>
    </section>

    <div class="mx-auto max-w-7xl px-5 py-8 sm:px-8 lg:py-11">
        @if ($featured->isNotEmpty())
            <section aria-labelledby="featured-heading" class="mb-12 border-b border-asonex-gold/20 pb-12">
                <div class="mb-4 flex items-end justify-between gap-4"><div><p class="designer-eyebrow !text-asonex-wine">Chosen by Asonex</p><h2 id="featured-heading" class="mt-1 font-display text-2xl font-semibold sm:text-3xl">Featured pieces</h2></div></div>
                <div class="-mx-5 flex snap-x gap-3 overflow-x-auto px-5 pb-2 [scrollbar-width:thin] sm:mx-0 sm:grid sm:grid-cols-3 sm:gap-5 sm:overflow-visible sm:px-0 lg:grid-cols-4">
                    @foreach ($featured as $product)
                        <x-product-card :product="$product" class="w-[46vw] max-w-[15rem] shrink-0 snap-start sm:w-auto sm:max-w-none" />
                    @endforeach
                </div>
            </section>
        @endif

        <div class="mb-7 flex items-end justify-between gap-5">
            <div><p class="designer-eyebrow !text-asonex-wine">Explore the marketplace</p><h2 class="mt-2 font-display text-2xl font-semibold sm:text-4xl">Products from Nigerian designers</h2></div>
            <p class="hidden max-w-md text-right text-sm leading-6 text-black/60 md:block">Browse every published collection in one place. Use the filters to find the right style, size and price.</p>
        </div>

        <details class="mb-6 designer-panel px-5 py-2 lg:hidden"><summary class="cursor-pointer font-semibold">Filter products</summary><div class="mt-3 pb-4">@include('shop.partials.filters', ['prefix' => 'mobile'])</div></details>

        <div class="grid gap-8 lg:grid-cols-[17rem_minmax(0,1fr)]">
            <aside class="hidden lg:block"><div class="sticky top-36 designer-panel p-6"><div class="mb-5 flex items-center gap-2 border-b border-asonex-gold/20 pb-4"><flux:icon.adjustments-horizontal class="size-5 text-asonex-emerald" /><h3 class="font-bold">Filter products</h3></div>@include('shop.partials.filters', ['prefix' => 'desktop'])</div></aside>

            <section aria-label="Products">
                <div class="mb-6 flex flex-col gap-4 designer-panel px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <div><p class="text-sm font-semibold">{{ number_format($products->total()) }} {{ Str::plural('product', $products->total()) }}</p>@if ($filters['q'])<p class="mt-1 text-sm text-black/60">Matching “{{ $filters['q'] }}”</p>@else<p class="mt-1 text-xs text-black/60">Across all published designer stores</p>@endif</div>
                    <form action="{{ route('home') }}" method="GET" class="flex items-center gap-3">
                        @foreach (array_filter(request()->only(['q', 'category', 'type', 'size', 'color', 'min_price', 'max_price', 'in_stock']), is_string(...)) as $key => $value)<input type="hidden" name="{{ $key }}" value="{{ $value }}" />@endforeach
                        <label for="sort" class="shrink-0 text-xs font-semibold text-black/60">Sort by</label>
                        <select id="sort" name="sort" onchange="this.form.submit()" class="designer-input min-w-0 flex-1 !font-semibold sm:w-52"><option value="newest" @selected($filters['sort'] === 'newest')>Newest</option><option value="price_low" @selected($filters['sort'] === 'price_low')>Price: low to high</option><option value="price_high" @selected($filters['sort'] === 'price_high')>Price: high to low</option><option value="name" @selected($filters['sort'] === 'name')>Name</option></select>
                    </form>
                </div>

                @if ($products->isEmpty())
                    <div class="rounded-[1.5rem] border border-dashed border-asonex-gold/40 bg-white px-6 py-20 text-center"><div class="mx-auto flex size-14 items-center justify-center rounded-full bg-asonex-ivory text-asonex-emerald"><flux:icon.magnifying-glass class="size-7" /></div><h2 class="mt-5 font-display text-3xl font-semibold">No products match those filters</h2><p class="mt-2 text-sm text-black/60">Try another search or clear some filters.</p><a href="{{ route('home') }}" class="mt-6 designer-button">View all products</a></div>
                @else
                    <div class="grid grid-cols-1 gap-x-3 gap-y-5 min-[360px]:grid-cols-2 sm:gap-y-8 sm:gap-x-5 xl:grid-cols-3">
                        @foreach ($products as $product)
                            <x-product-card :product="$product" />
                        @endforeach
                    </div>
                    @if ($products->hasPages())<div class="mt-12 border-t border-asonex-gold/20 pt-7">{{ $products->links() }}</div>@endif
                @endif
            </section>
        </div>
    </div>
</x-layouts::marketplace>
