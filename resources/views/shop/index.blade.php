<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head', ['title' => 'Shop Nigerian fashion'])
        <meta name="description" content="Discover ready-to-wear and made-to-order pieces from independent Nigerian fashion designers." />
    </head>
    <body class="min-h-screen bg-[#f8f6f2] text-[#201c1a] antialiased">
        <header class="sticky top-0 z-30 border-b border-black/10 bg-[#f8f6f2]/95 backdrop-blur">
            <div class="mx-auto flex max-w-7xl items-center justify-between px-5 py-4 sm:px-8">
                <a href="{{ route('home') }}" class="flex items-center gap-3"><span class="flex size-10 items-center justify-center rounded-full bg-[#201c1a] text-[#c7a06a]"><x-app-logo-icon class="size-6" /></span><span><span class="block font-display text-xl font-semibold leading-none">FashionHub</span><span class="mt-1 block text-[0.6rem] font-bold uppercase tracking-[0.25em] text-[#8b5e3c]">Nigeria</span></span></a>
                <nav class="hidden items-center gap-7 text-sm font-semibold md:flex"><a href="{{ route('shop') }}" class="text-[#70263d]">Shop</a><a href="{{ route('home') }}#custom">Custom orders</a><a href="{{ route('home') }}#designers">Designers</a></nav>
                @auth<div class="flex items-center gap-3"><livewire:cart.indicator /><a href="{{ route('dashboard') }}" class="rounded-full bg-[#201c1a] px-5 py-2.5 text-sm font-semibold text-white">Dashboard</a></div>@else<div class="flex items-center gap-4"><a href="{{ route('login') }}" class="hidden text-sm font-semibold sm:block">Log in</a><a href="{{ route('register') }}" class="rounded-full bg-[#201c1a] px-5 py-2.5 text-sm font-semibold text-white">Create account</a></div>@endauth
            </div>
        </header>

        <main>
            <section class="border-b border-black/10 bg-[#201c1a] px-5 py-14 text-white sm:px-8 lg:py-20">
                <div class="mx-auto max-w-7xl">
                    <p class="text-xs font-bold uppercase tracking-[0.22em] text-[#c7a06a]">The marketplace edit</p>
                    <div class="mt-4 flex flex-col gap-7 lg:flex-row lg:items-end lg:justify-between">
                        <div><h1 class="max-w-3xl font-display text-5xl font-semibold leading-[0.98] sm:text-6xl">Nigerian fashion,<br>ready to discover.</h1><p class="mt-5 max-w-xl text-base leading-7 text-white/60">Shop published collections and made-to-order pieces from verified independent designers.</p></div>
                        <form action="{{ route('shop') }}" method="GET" class="flex w-full max-w-xl rounded-full bg-white p-1.5 text-[#201c1a]">
                            <input name="q" value="{{ $filters['q'] }}" type="search" placeholder="Search pieces or designers" class="min-w-0 flex-1 border-0 bg-transparent px-5 text-base outline-none focus:ring-0" />
                            <button class="rounded-full bg-[#70263d] px-6 py-3 text-sm font-semibold text-white" type="submit">Search</button>
                        </form>
                    </div>
                </div>
            </section>

            <div class="mx-auto max-w-7xl px-5 py-8 sm:px-8 lg:py-12">
                <details class="mb-6 rounded-2xl border border-black/10 bg-white p-5 lg:hidden">
                    <summary class="cursor-pointer font-semibold">Filter products</summary>
                    <div class="mt-6">@include('shop.partials.filters', ['prefix' => 'mobile'])</div>
                </details>

                <div class="grid gap-10 lg:grid-cols-[17rem_1fr]">
                    <aside class="hidden lg:block"><div class="sticky top-24 rounded-3xl border border-black/10 bg-white p-6">@include('shop.partials.filters', ['prefix' => 'desktop'])</div></aside>

                    <section>
                        <div class="mb-7 flex flex-col gap-4 border-b border-black/10 pb-5 sm:flex-row sm:items-center sm:justify-between">
                            <div><p class="text-sm text-black/50">{{ $products->total() }} {{ Str::plural('piece', $products->total()) }}</p>@if ($filters['q'])<h2 class="mt-1 font-display text-2xl font-semibold">Results for “{{ $filters['q'] }}”</h2>@endif</div>
                            <form action="{{ route('shop') }}" method="GET" class="flex items-center gap-3">
                                @foreach (request()->except(['sort', 'page']) as $key => $value)<input type="hidden" name="{{ $key }}" value="{{ $value }}" />@endforeach
                                <label for="sort" class="text-sm text-black/50">Sort</label>
                                <select id="sort" name="sort" onchange="this.form.submit()" class="appearance-none rounded-xl border border-black/15 bg-white px-4 py-2.5 text-sm font-semibold">
                                    <option value="newest" @selected($filters['sort'] === 'newest')>Newest</option><option value="price_low" @selected($filters['sort'] === 'price_low')>Price: low to high</option><option value="price_high" @selected($filters['sort'] === 'price_high')>Price: high to low</option><option value="name" @selected($filters['sort'] === 'name')>Name</option>
                                </select>
                            </form>
                        </div>

                        @if ($products->isEmpty())
                            <div class="rounded-3xl border border-dashed border-black/15 bg-white px-6 py-20 text-center"><h2 class="font-display text-3xl font-semibold">No pieces match those filters</h2><p class="mt-2 text-sm text-black/50">Clear some filters or search for something different.</p><a href="{{ route('shop') }}" class="mt-6 inline-flex rounded-full bg-[#201c1a] px-6 py-3 text-sm font-semibold text-white">View all products</a></div>
                        @else
                            <div class="grid grid-cols-2 gap-x-4 gap-y-8 sm:gap-x-6 lg:grid-cols-3">
                                @foreach ($products as $product)
                                    @php
                                        $stock = $product->variants->sum('stock_quantity');
                                        $lowStock = $product->type === \App\Enums\ProductType::ReadyToWear && $stock > 0 && $stock <= $product->variants->sum('low_stock_threshold');
                                    @endphp
                                    <article class="group min-w-0">
                                        <a href="{{ route('products.show', $product) }}" class="relative block aspect-[3/4] overflow-hidden rounded-2xl bg-[#e9e3db]">
                                            @if ($product->primaryImage)<img src="{{ asset('storage/'.$product->primaryImage->path) }}" alt="{{ $product->primaryImage->alt_text ?: $product->name }}" class="size-full object-cover transition duration-500 group-hover:scale-[1.03]" />@endif
                                            <span class="absolute left-3 top-3 rounded-full bg-white/90 px-3 py-1 text-xs font-semibold backdrop-blur">{{ $product->type->label() }}</span>
                                            @if ($lowStock)<span class="absolute bottom-3 left-3 rounded-full bg-[#70263d] px-3 py-1 text-xs font-semibold text-white">Only {{ $stock }} left</span>@elseif ($product->type === \App\Enums\ProductType::ReadyToWear && $stock === 0)<span class="absolute bottom-3 left-3 rounded-full bg-black/75 px-3 py-1 text-xs font-semibold text-white">Sold out</span>@endif
                                        </a>
                                        <div class="mt-4"><a href="{{ route('designers.show', $product->designerProfile) }}" class="text-xs font-bold uppercase tracking-[0.12em] text-[#8b5e3c]">{{ $product->designerProfile->brand_name }}</a><a href="{{ route('products.show', $product) }}" class="mt-1 block truncate font-semibold">{{ $product->name }}</a><div class="mt-2 flex items-center justify-between gap-2"><span class="font-semibold">{{ $product->formattedPrice() }}</span><span class="truncate text-xs text-black/45">{{ $product->category->name }}</span></div></div>
                                    </article>
                                @endforeach
                            </div>
                            @if ($products->hasPages())<div class="mt-12 border-t border-black/10 pt-7">{{ $products->links() }}</div>@endif
                        @endif
                    </section>
                </div>
            </div>
        </main>
    </body>
</html>
