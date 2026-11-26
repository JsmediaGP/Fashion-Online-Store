<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>@include('partials.head')</head>
    <body class="min-h-screen bg-[#f8f6f2] text-[#201c1a] antialiased">
        <header class="border-b border-black/10 bg-white/90 backdrop-blur">
            <div class="mx-auto flex max-w-7xl items-center justify-between px-5 py-4 sm:px-8">
                <a href="{{ route('home') }}" class="flex items-center gap-3"><span class="flex size-9 items-center justify-center rounded-full bg-[#201c1a] text-[#c7a06a]"><x-app-logo-icon class="size-6" /></span><span class="font-display text-xl font-semibold">FashionHub NG</span></a>
                @auth<a href="{{ route('dashboard') }}" class="text-sm font-semibold">Dashboard</a>@else<a href="{{ route('login') }}" class="text-sm font-semibold">Sign in</a>@endauth
            </div>
        </header>

        <main class="mx-auto max-w-7xl px-5 py-8 sm:px-8 lg:py-14">
            <div class="mb-7 text-sm text-black/55"><a href="{{ route('designers.show', $product->designerProfile) }}" class="font-semibold text-[#70263d]">{{ $product->designerProfile->brand_name }}</a> / {{ $product->category->name }}</div>
            <div class="grid gap-10 lg:grid-cols-[1.2fr_0.8fr] lg:gap-14">
                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach ($product->images as $image)
                        <img src="{{ asset('storage/'.$image->path) }}" alt="{{ $image->alt_text ?: $product->name }}" class="aspect-[3/4] size-full rounded-2xl bg-[#ebe5dd] object-cover {{ $loop->first ? 'sm:col-span-2 sm:aspect-[4/3]' : '' }}" />
                    @endforeach
                </div>

                <aside class="h-fit lg:sticky lg:top-8">
                    <p class="text-sm font-bold uppercase tracking-[0.16em] text-[#8b5e3c]">{{ $product->type->label() }} · {{ $product->category->name }}</p>
                    <h1 class="mt-4 font-display text-4xl font-semibold leading-tight sm:text-5xl">{{ $product->name }}</h1>
                    <p class="mt-5 text-2xl font-semibold">{{ $product->formattedPrice() }}</p>
                    <p class="mt-7 whitespace-pre-line text-base leading-7 text-black/65">{{ $product->description }}</p>

                    <div class="mt-8 space-y-4 border-y border-black/10 py-6 text-sm">
                        @if ($product->materials)<div class="flex justify-between gap-5"><span class="text-black/50">Materials</span><span class="text-right font-semibold">{{ $product->materials }}</span></div>@endif
                        <div class="flex justify-between gap-5"><span class="text-black/50">Designed by</span><a href="{{ route('designers.show', $product->designerProfile) }}" class="text-right font-semibold text-[#70263d]">{{ $product->designerProfile->brand_name }}</a></div>
                        @if ($product->production_days)<div class="flex justify-between gap-5"><span class="text-black/50">Production time</span><span class="font-semibold">{{ $product->production_days }} days</span></div>@endif
                    </div>

                    @if ($product->type === \App\Enums\ProductType::ReadyToWear)
                        @php
                            $availableVariants = $product->variants->where('stock_quantity', '>', 0);
                            $sizes = $product->variants->pluck('size')->unique()->values();
                            $colours = $product->variants->unique('color_name')->values();
                        @endphp
                        <div class="mt-7 rounded-2xl bg-white p-5 ring-1 ring-black/5">
                            <div class="flex items-center justify-between"><p class="font-semibold">Available options</p><span class="text-sm {{ $availableVariants->isEmpty() ? 'text-red-600' : 'text-emerald-700' }}">{{ $availableVariants->isEmpty() ? 'Sold out' : $availableVariants->sum('stock_quantity').' available' }}</span></div>
                            <div class="mt-5">
                                <p class="text-sm text-black/50">Sizes</p>
                                <div class="mt-2 flex flex-wrap gap-2">@foreach ($sizes as $size)<span class="min-w-10 rounded-lg border border-black/15 px-3 py-2 text-center text-sm font-semibold">{{ $size }}</span>@endforeach</div>
                            </div>
                            <div class="mt-5">
                                <p class="text-sm text-black/50">Colours</p>
                                <div class="mt-2 flex flex-wrap gap-3">@foreach ($colours as $variant)<span class="inline-flex items-center gap-2 text-sm font-medium"><span class="size-5 rounded-full border border-black/15" style="background-color: {{ $variant->color_hex ?: '#d4d4d4' }}"></span>{{ $variant->color_name }}</span>@endforeach</div>
                            </div>
                        </div>
                        <button disabled class="mt-4 w-full rounded-xl bg-[#201c1a] px-5 py-4 text-sm font-semibold text-white opacity-50">Add to bag — checkout coming next</button>
                    @else
                        <button disabled class="mt-7 w-full rounded-xl bg-[#201c1a] px-5 py-4 text-sm font-semibold text-white opacity-50">Request made-to-order piece — coming next</button>
                    @endif
                    @if ($product->care_instructions)<div class="mt-7 rounded-2xl bg-white p-5 ring-1 ring-black/5"><p class="font-semibold">Care instructions</p><p class="mt-2 text-sm leading-6 text-black/60">{{ $product->care_instructions }}</p></div>@endif
                </aside>
            </div>
        </main>
    </body>
</html>
