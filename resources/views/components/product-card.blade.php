@props(['product'])

@php
    $images = $product->images;
    $imageCount = $images->count();
    $stock = $product->variants->sum('stock_quantity');
    $lowStock = $product->type === \App\Enums\ProductType::ReadyToWear
        && $stock > 0
        && $stock <= $product->variants->sum('low_stock_threshold');
    $reviewsCount = (int) ($product->reviews_count ?? 0);
    $soldCount = (int) ($product->sold_count ?? 0);
@endphp

<article
    {{ $attributes->merge(['class' => 'group min-w-0 overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-black/5 transition hover:-translate-y-0.5 hover:shadow-md']) }}
    x-data="{ activeImage: 0, imageCount: {{ $imageCount }}, previous() { this.activeImage = (this.activeImage - 1 + this.imageCount) % this.imageCount }, next() { this.activeImage = (this.activeImage + 1) % this.imageCount } }"
    @keydown.left.prevent="imageCount > 1 && previous()"
    @keydown.right.prevent="imageCount > 1 && next()"
>
    <div class="relative aspect-[3/4] overflow-hidden bg-[#e9e3db]">
        @forelse ($images as $image)
            <a
                href="{{ route('products.show', $product) }}"
                x-show="activeImage === {{ $loop->index }}"
                x-transition.opacity.duration.300ms
                @if (! $loop->first) x-cloak @endif
                class="absolute inset-0"
                aria-label="View {{ $product->name }}"
            >
                <img src="{{ asset('storage/'.$image->path) }}" alt="{{ $image->alt_text ?: $product->name }}" class="size-full object-cover transition duration-500 group-hover:scale-[1.035]" />
            </a>
        @empty
            <a href="{{ route('products.show', $product) }}" class="absolute inset-0 flex items-center justify-center text-black/25" aria-label="View {{ $product->name }}">
                <flux:icon.photo class="size-10" />
            </a>
        @endforelse

        <span class="absolute left-3 top-3 rounded-lg bg-white/95 px-2.5 py-1 text-[0.65rem] font-bold shadow-sm backdrop-blur">{{ $product->type->label() }}</span>

        @if ($lowStock)
            <span class="absolute bottom-3 left-3 rounded-lg bg-asonex-emerald px-2.5 py-1 text-[0.65rem] font-bold text-white">Only {{ $stock }} left</span>
        @elseif ($product->type === \App\Enums\ProductType::ReadyToWear && $stock === 0)
            <span class="absolute bottom-3 left-3 rounded-lg bg-black/75 px-2.5 py-1 text-[0.65rem] font-bold text-white">Sold out</span>
        @endif

        @if ($imageCount > 1)
            <button type="button" @click="previous()" class="absolute left-2 top-1/2 flex size-8 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 text-asonex-charcoal opacity-100 shadow-sm transition hover:bg-white sm:opacity-0 sm:group-hover:opacity-100" aria-label="Previous image">
                <flux:icon.chevron-left class="size-4" />
            </button>
            <button type="button" @click="next()" class="absolute right-2 top-1/2 flex size-8 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 text-asonex-charcoal opacity-100 shadow-sm transition hover:bg-white sm:opacity-0 sm:group-hover:opacity-100" aria-label="Next image">
                <flux:icon.chevron-right class="size-4" />
            </button>
            <div class="absolute bottom-3 right-3 flex gap-1 rounded-full bg-black/35 px-2 py-1.5 backdrop-blur" aria-hidden="true">
                @foreach ($images as $image)
                    <span class="size-1.5 rounded-full transition" :class="activeImage === {{ $loop->index }} ? 'bg-white' : 'bg-white/45'"></span>
                @endforeach
            </div>
        @endif
    </div>

    <div class="p-4">
        <a href="{{ route('designers.show', $product->designerProfile) }}" class="text-[0.65rem] font-bold uppercase tracking-[0.12em] text-asonex-wine">{{ $product->designerProfile->brand_name }}</a>
        <a href="{{ route('products.show', $product) }}" class="mt-1.5 block truncate text-sm font-semibold sm:text-base">{{ $product->name }}</a>
        <div class="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs">
            @if ($reviewsCount > 0)
                <span class="font-semibold text-amber-600">★ {{ number_format((float) $product->reviews_avg_rating, 1) }}</span>
                <span class="text-black/40">({{ number_format($reviewsCount) }})</span>
            @else
                <span class="font-medium text-black/40">☆ 0 ratings</span>
            @endif
            <span class="text-black/20">·</span>
            <span class="text-black/50">{{ number_format($soldCount) }} sold</span>
        </div>
        <div class="mt-3 flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between sm:gap-2">
            <span class="text-sm font-bold sm:text-base">{{ $product->formattedPriceRange() }}</span>
            <span class="truncate text-[0.65rem] text-black/40 sm:text-xs">{{ $product->category->name }}</span>
        </div>
    </div>
</article>
