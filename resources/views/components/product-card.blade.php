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
    {{ $attributes->merge(['class' => 'group min-w-0 overflow-hidden designer-panel transition hover:-translate-y-0.5 hover:border-asonex-gold/35']) }}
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

        <div class="absolute right-3 top-3 z-10"><livewire:wishlist.toggle :product-id="$product->id" :key="'wish-'.$product->id" /></div>

        <span class="absolute left-3 top-3 rounded-lg bg-white/95 px-2.5 py-1 text-[0.7rem] font-bold shadow-sm backdrop-blur">{{ $product->type->label() }}</span>

        @if (! $product->designerProfile->is_accepting_orders)
            <span class="absolute bottom-3 left-3 rounded-lg bg-black/75 px-2.5 py-1 text-[0.7rem] font-bold text-white">Not taking orders</span>
        @elseif ($lowStock)
            <span class="absolute bottom-3 left-3 rounded-lg bg-asonex-emerald px-2.5 py-1 text-[0.7rem] font-bold text-white">Only {{ $stock }} left</span>
        @elseif ($product->type === \App\Enums\ProductType::ReadyToWear && $stock === 0)
            <span class="absolute bottom-3 left-3 rounded-lg bg-black/75 px-2.5 py-1 text-[0.7rem] font-bold text-white">Sold out</span>
        @endif

        @if ($imageCount > 1)
            <button type="button" @click="previous()" class="absolute left-2 top-1/2 hidden size-10 -translate-y-1/2 sm:flex items-center justify-center rounded-full bg-white/90 text-asonex-charcoal opacity-100 shadow-sm transition hover:bg-white lg:opacity-0 lg:focus-visible:opacity-100 lg:group-hover:opacity-100" aria-label="Previous image">
                <flux:icon.chevron-left class="size-4" />
            </button>
            <button type="button" @click="next()" class="absolute right-2 top-1/2 hidden size-10 -translate-y-1/2 sm:flex items-center justify-center rounded-full bg-white/90 text-asonex-charcoal opacity-100 shadow-sm transition hover:bg-white lg:opacity-0 lg:focus-visible:opacity-100 lg:group-hover:opacity-100" aria-label="Next image">
                <flux:icon.chevron-right class="size-4" />
            </button>
            <div class="absolute bottom-3 right-3 hidden gap-1 sm:flex rounded-full bg-black/35 px-2 py-1.5 backdrop-blur" aria-hidden="true">
                @foreach ($images as $image)
                    <span class="size-1.5 rounded-full transition" :class="activeImage === {{ $loop->index }} ? 'bg-white' : 'bg-white/45'"></span>
                @endforeach
            </div>
        @endif
    </div>

    <div class="p-3 sm:p-4">
        <a href="{{ route('designers.show', $product->designerProfile) }}" class="inline-flex min-h-6 items-center text-[0.7rem] font-bold uppercase tracking-[0.12em] text-asonex-wine">{{ $product->designerProfile->brand_name }}</a>
        <a href="{{ route('products.show', $product) }}" class="mt-1 block py-1 text-sm leading-5 font-semibold sm:text-base sm:leading-6">{{ $product->name }}</a>
        <div class="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs">
            @if ($reviewsCount > 0)
                <span class="font-semibold text-amber-700">★ {{ number_format((float) $product->reviews_avg_rating, 1) }}</span>
                <span class="text-black/60">({{ number_format($reviewsCount) }})</span>
            @else
                <span class="font-medium text-black/60">☆ 0 ratings</span>
            @endif
            <span aria-hidden="true" class="text-black/60">·</span>
            <span class="text-black/60">{{ number_format($soldCount) }} sold</span>
        </div>
        <div class="mt-3 flex flex-col gap-1 xl:flex-row xl:items-end xl:justify-between xl:gap-2">
            <span class="text-sm font-bold sm:text-base">{{ $product->formattedPriceRange() }}</span>
            <span class="min-w-0 truncate text-[0.7rem] text-black/60 sm:text-xs">{{ $product->category->name }}</span>
        </div>
    </div>
</article>
