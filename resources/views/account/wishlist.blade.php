<x-layouts::account title="Saved items">
    <header class="designer-page-header mb-5">
        <p class="designer-eyebrow">For later</p>
        <h1 class="designer-page-title">Saved items</h1>
        <p class="designer-page-copy">Pieces you liked. Tap the heart on any product to save it here.</p>
    </header>
    <div class="designer-panel mb-5 overflow-hidden p-2">@include('partials.account-navigation')</div>

    @if ($available->isEmpty() && $unavailable->isEmpty())
        <div class="designer-panel px-6 py-16 text-center">
            <span class="mx-auto flex size-14 items-center justify-center rounded-full bg-asonex-ivory text-asonex-wine"><flux:icon.heart class="size-7" /></span>
            <h2 class="mt-5 font-display text-2xl font-semibold">Nothing saved yet</h2>
            <p class="mt-2 text-sm text-black/60">Save pieces you like and come back to them any time.</p>
            <a href="{{ route('home') }}" class="designer-button mt-6">Browse the shop</a>
        </div>
    @else
        @if ($available->isNotEmpty())
            <div class="grid grid-cols-1 gap-x-3 gap-y-5 min-[360px]:grid-cols-2 sm:gap-y-8 lg:grid-cols-3">
                @foreach ($available as $item)
                    <x-product-card :product="$item->product" wire:key="saved-{{ $item->id }}" />
                @endforeach
            </div>
        @endif

        @if ($unavailable->isNotEmpty())
            <section class="designer-panel mt-6 overflow-hidden">
                <div class="border-b border-asonex-gold/20 px-5 py-4"><h2 class="designer-section-title !text-lg">No longer available</h2></div>
                <ul class="divide-y divide-asonex-gold/15">
                    @foreach ($unavailable as $item)
                        <li class="flex items-center justify-between gap-4 px-5 py-4"><div class="min-w-0"><p class="font-semibold break-words">{{ $item->product->name }}</p><p class="mt-1 text-sm text-black/60">{{ $item->product->designerProfile->brand_name }}</p></div><livewire:wishlist.toggle :product-id="$item->product_id" :key="'gone-'.$item->id" /></li>
                    @endforeach
                </ul>
            </section>
        @endif
    @endif
</x-layouts::account>
