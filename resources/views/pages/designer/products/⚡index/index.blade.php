<div class="mx-auto w-full max-w-7xl space-y-8 px-4 py-8 sm:px-6 lg:py-10">
    <header class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-sm font-bold uppercase tracking-[0.16em] text-[#6A0D2B]">Designer catalogue</p>
            <h1 class="mt-2 font-display text-4xl font-semibold tracking-tight text-zinc-950 dark:text-white">Products</h1>
            <p class="mt-2 text-base text-zinc-600 dark:text-zinc-300">Create drafts and publish pieces directly to your storefront.</p>
        </div>
        <flux:button :href="route('designer.products.create')" variant="primary" wire:navigate>Add product</flux:button>
    </header>

    <nav aria-label="Filter products by status" class="overflow-x-auto border-b border-zinc-200 dark:border-zinc-700">
        <div class="flex min-w-max gap-7">
            @foreach ($this->filters as $value => $label)
                <button
                    type="button"
                    wire:click="$set('status', '{{ $value }}')"
                    @class([
                        'flex items-center gap-2 border-b-2 px-1 pb-3 text-sm font-semibold transition-colors',
                        'border-[#0B3D2E] text-[#0B3D2E] dark:border-[#e6a8bb] dark:text-[#e6a8bb]' => $status === $value,
                        'border-transparent text-zinc-500 hover:border-zinc-300 hover:text-zinc-900 dark:hover:text-white' => $status !== $value,
                    ])
                    @if ($status === $value) aria-current="page" @endif
                >
                    {{ $label }}
                    <span @class([
                        'rounded-full px-2 py-0.5 text-xs tabular-nums',
                        'bg-[#f3e7eb] text-[#0B3D2E] dark:bg-[#0B3D2E]/30 dark:text-[#f0c5d2]' => $status === $value,
                        'bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300' => $status !== $value,
                    ])>{{ $this->statusCounts[$value] }}</span>
                </button>
            @endforeach
        </div>
    </nav>

    @if ($this->products->isEmpty())
        <section class="rounded-3xl border border-dashed border-zinc-300 bg-white px-6 py-20 text-center dark:border-zinc-700 dark:bg-zinc-900">
            <div class="mx-auto flex size-14 items-center justify-center rounded-full bg-[#f2ece4] text-[#0B3D2E]"><flux:icon.shopping-bag class="size-7" /></div>
            @if ($status === 'all')
                <h2 class="mt-5 font-display text-3xl font-semibold text-zinc-950 dark:text-white">Build your first collection</h2>
                <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-zinc-500">Add a ready-to-wear or made-to-order piece with strong images, clear pricing and useful product details.</p>
                <flux:button :href="route('designer.products.create')" variant="primary" class="mt-7" wire:navigate>Create first product</flux:button>
            @else
                <h2 class="mt-5 font-display text-3xl font-semibold text-zinc-950 dark:text-white">No {{ strtolower($this->filters[$status]) }} found</h2>
                <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-zinc-500">Products with this status will appear here.</p>
                <button type="button" wire:click="$set('status', 'all')" class="mt-7 text-sm font-semibold text-[#0B3D2E]">View all products</button>
            @endif
        </section>
    @else
        <div class="grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($this->products as $product)
                @php
                    $badge = match ($product->status) {
                        \App\Enums\ProductStatus::Published => 'bg-emerald-100 text-emerald-800',
                        \App\Enums\ProductStatus::Archived => 'bg-zinc-200 text-zinc-700',
                        default => 'bg-zinc-100 text-zinc-700',
                    };
                @endphp
                <article class="overflow-hidden rounded-3xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                    <div class="aspect-[4/3] bg-[#eee8e1]">
                        @if ($product->primaryImage)
                            <img src="{{ asset('storage/'.$product->primaryImage->path) }}" alt="{{ $product->primaryImage->alt_text ?: $product->name }}" class="size-full object-cover" />
                        @else
                            <div class="flex size-full items-center justify-center text-sm text-zinc-400">No product image</div>
                        @endif
                    </div>
                    <div class="p-5">
                        <div class="flex items-start justify-between gap-4">
                            <div><p class="text-sm text-zinc-500">{{ $product->category->name }}</p><h2 class="mt-1 text-lg font-semibold text-zinc-950 dark:text-white">{{ $product->name }}</h2></div>
                            <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold {{ $badge }}">{{ $product->status->label() }}</span>
                        </div>
                        <div class="mt-3 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs">
                            @if ((int) $product->reviews_count > 0)
                                <span class="font-semibold text-amber-600">★ {{ number_format((float) $product->reviews_avg_rating, 1) }}</span>
                                <span class="text-zinc-400">({{ number_format((int) $product->reviews_count) }})</span>
                            @else
                                <span class="text-zinc-500">☆ 0 ratings</span>
                            @endif
                            <span class="text-zinc-300">·</span>
                            <span class="text-zinc-500">{{ number_format((int) ($product->sold_count ?? 0)) }} sold</span>
                        </div>
                        <div class="mt-5 flex items-center justify-between">
                            <div><span class="text-lg font-semibold text-zinc-950 dark:text-white">{{ $product->formattedPriceRange() }}</span>@if ($product->type === \App\Enums\ProductType::ReadyToWear)<span class="mt-1 block text-xs text-zinc-500">{{ $product->totalStock() }} units across {{ $product->variants->count() }} variants</span>@endif</div>
                            <a href="{{ route('designer.products.edit', $product) }}" class="text-sm font-semibold text-[#0B3D2E]" wire:navigate>{{ $product->status === \App\Enums\ProductStatus::Draft ? 'Continue draft' : 'Edit product' }}</a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</div>
