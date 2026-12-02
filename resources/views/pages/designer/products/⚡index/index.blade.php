<div class="designer-page">
    <header class="designer-page-header">
        <div class="flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="designer-eyebrow">Designer catalogue</p>
                <h1 class="designer-page-title">Products</h1>
                <p class="designer-page-copy">Build your collection, manage stock and control what shoppers see on your storefront.</p>
            </div>
            <a href="{{ route('designer.products.create') }}" class="designer-action-primary" wire:navigate>
                <flux:icon.plus class="size-4" /> Add product
            </a>
        </div>
    </header>

    <nav data-scroll-fade aria-label="Filter products by status" class="designer-panel flex overflow-x-auto p-2 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
        <div class="flex min-w-max gap-1">
            @foreach ($this->filters as $value => $label)
                <button
                    type="button"
                    wire:click="$set('status', '{{ $value }}')"
                    @class([
                        'designer-filter-pill',
                        'designer-filter-pill-active' => $status === $value,
                    ])
                    @if ($status === $value) aria-current="page" @endif
                >
                    {{ $label }}
                    <span @class([
                        'rounded-full px-2 py-0.5 text-xs tabular-nums',
                        'bg-white/15 text-white' => $status === $value,
                        'bg-asonex-ivory text-asonex-emerald dark:bg-white/10 dark:text-zinc-200' => $status !== $value,
                    ])>{{ $this->statusCounts[$value] }}</span>
                </button>
            @endforeach
        </div>
    </nav>

    @if ($this->products->isEmpty())
        <section class="designer-panel border-dashed px-6 py-20 text-center">
            <div class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-asonex-ivory text-asonex-emerald"><flux:icon.shopping-bag class="size-7" /></div>
            @if ($status === 'all')
                <h2 class="mt-5 font-display text-3xl font-semibold text-zinc-950 dark:text-white">Build your first collection</h2>
                <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-zinc-500 dark:text-zinc-400">Add a ready-to-wear or made-to-order piece with strong images, clear pricing and useful product details.</p>
                <a href="{{ route('designer.products.create') }}" class="mt-7 inline-flex min-h-11 items-center rounded-xl bg-asonex-emerald px-5 py-3 text-sm font-extrabold text-white" wire:navigate>Create first product</a>
            @else
                <h2 class="mt-5 font-display text-3xl font-semibold text-zinc-950 dark:text-white">No {{ strtolower($this->filters[$status]) }} found</h2>
                <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-zinc-500 dark:text-zinc-400">Products with this status will appear here.</p>
                <button type="button" wire:click="$set('status', 'all')" class="mt-5 inline-flex min-h-11 items-center text-sm font-bold text-asonex-emerald hover:text-asonex-wine dark:text-asonex-gold dark:hover:text-white">View all products</button>
            @endif
        </section>
    @else
        <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($this->products as $product)
                @php
                    $badge = match ($product->status) {
                        \App\Enums\ProductStatus::Published => 'bg-asonex-emerald text-white',
                        \App\Enums\ProductStatus::TakenDown => 'bg-red-100 text-red-800',
                        \App\Enums\ProductStatus::Archived => 'bg-asonex-charcoal/80 text-white',
                        default => 'bg-asonex-ivory text-asonex-wine ring-1 ring-asonex-gold/25',
                    };
                @endphp
                <article class="designer-panel group overflow-hidden transition duration-200 hover:-translate-y-1 hover:border-asonex-gold/35">
                    <div class="relative aspect-[4/5] overflow-hidden bg-[#eee8e1]">
                        @if ($product->primaryImage)
                            <img src="{{ asset('storage/'.$product->primaryImage->path) }}" alt="{{ $product->primaryImage->alt_text ?: $product->name }}" class="size-full object-cover transition duration-500 group-hover:scale-[1.03]" />
                        @else
                            <div class="flex size-full items-center justify-center text-sm text-zinc-500 dark:text-zinc-400">No product image</div>
                        @endif
                        <span class="absolute left-3 top-3 rounded-full px-3 py-1.5 text-xs font-bold shadow-sm {{ $badge }}">{{ $product->status->label() }}</span>
                        @if ($product->status->canBeEdited())
                        <a href="{{ route('designer.products.edit', $product) }}" class="absolute bottom-3 right-3 flex size-10 items-center justify-center rounded-full bg-white text-asonex-emerald shadow-lg transition hover:bg-asonex-gold hover:text-asonex-charcoal" aria-label="Edit {{ $product->name }}" wire:navigate><flux:icon.pencil-square class="size-4" /></a>
                        @endif
                    </div>
                    <div class="p-5">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-[0.12em] text-asonex-wine dark:text-asonex-gold">{{ $product->category->name }}</p>
                            <h2 class="mt-1.5 break-words font-display text-xl font-semibold text-asonex-charcoal dark:text-white">{{ $product->name }}</h2>
                        </div>
                        @if ($product->takedown_reason)<p class="mt-3 rounded-xl bg-red-50 p-3 text-sm text-red-800">Taken down: {{ $product->takedown_reason }}</p>@endif
                        <div class="mt-3 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs">
                            @if ((int) $product->reviews_count > 0)
                                <span class="font-semibold text-amber-700 dark:text-asonex-gold">★ {{ number_format((float) $product->reviews_avg_rating, 1) }}</span>
                                <span class="text-zinc-500 dark:text-zinc-400">({{ number_format((int) $product->reviews_count) }})</span>
                            @else
                                <span class="text-zinc-500 dark:text-zinc-400">☆ 0 ratings</span>
                            @endif
                            <span aria-hidden="true" class="text-zinc-500 dark:text-zinc-400">·</span>
                            <span class="text-zinc-500 dark:text-zinc-400">{{ number_format((int) ($product->sold_count ?? 0)) }} sold</span>
                        </div>
                        <div class="mt-5 flex items-end justify-between gap-4 border-t border-asonex-gold/15 pt-4">
                            <div><span class="text-lg font-bold text-asonex-charcoal dark:text-white">{{ $product->formattedPriceRange() }}</span>@if ($product->type === \App\Enums\ProductType::ReadyToWear)<span class="mt-1 block text-xs text-zinc-500 dark:text-zinc-400">{{ $product->totalStock() }} units · {{ $product->variants->count() }} variants</span>@endif</div>
                        @if ($product->status->canBeEdited())
                            <a href="{{ route('designer.products.edit', $product) }}" class="inline-flex min-h-11 shrink-0 items-center text-sm font-bold text-asonex-emerald hover:text-asonex-wine dark:text-asonex-gold dark:hover:text-white" wire:navigate>{{ $product->status === \App\Enums\ProductStatus::Draft ? 'Continue draft' : 'Edit' }}</a>
                        @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</div>
