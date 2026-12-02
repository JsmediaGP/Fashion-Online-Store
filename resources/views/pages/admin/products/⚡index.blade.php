<?php

use App\Enums\ProductStatus;
use App\Models\Product;
use App\Services\ProductModerationService;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Products')] class extends Component {
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $status = 'published';

    #[Locked]
    public ?int $removingId = null;

    public string $reason = '';

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'status'], true)) {
            $this->resetPage();
        }
    }

    public function confirmTakedown(int $productId): void
    {
        $this->removingId = Product::query()->findOrFail($productId)->id;
        $this->reset('reason');
        $this->resetValidation();
        Flux::modal('take-down-product')->show();
    }

    public function takeDown(ProductModerationService $moderation): void
    {
        $this->validate(['reason' => ['required', 'string', 'min:10', 'max:1000']]);
        $product = Product::query()->findOrFail($this->removingId);
        $moderation->takeDown($product, Auth::user(), $this->reason);

        $this->reset('removingId', 'reason');
        Flux::modal('take-down-product')->close();
        Flux::toast(variant: 'success', text: $product->name.' has been taken down.');
    }

    public function feature(int $productId, bool $featured, ProductModerationService $moderation): void
    {
        $product = Product::query()->findOrFail($productId);
        $moderation->setFeatured($product, Auth::user(), $featured);
        Flux::toast(variant: 'success', text: $featured ? $product->name.' is now featured in the shop.' : $product->name.' is no longer featured.');
    }

    public function restore(int $productId, ProductModerationService $moderation): void
    {
        $product = Product::query()->findOrFail($productId);
        $moderation->restore($product, Auth::user());
        Flux::toast(variant: 'success', text: $product->name.' was returned to the designer as a draft.');
    }

    public function products(): LengthAwarePaginator
    {
        return Product::query()
            ->with(['designerProfile:id,brand_name,slug', 'category:id,name', 'primaryImage'])
            ->when($this->status === 'featured', fn ($query) => $query->whereNotNull('featured_at'))
            ->when(ProductStatus::tryFrom($this->status), fn ($query, ProductStatus $status) => $query->where('status', $status))
            ->when(trim($this->search) !== '', function ($query): void {
                $search = '%'.trim($this->search).'%';
                $query->where(fn ($query) => $query
                    ->where('name', 'like', $search)
                    ->orWhereHas('designerProfile', fn ($query) => $query->where('brand_name', 'like', $search)));
            })
            ->latest('id')
            ->paginate(20);
    }
}; ?>

@php($products = $this->products())

<div class="designer-page">
    <header class="designer-page-header">
        <p class="designer-eyebrow">Marketplace operations</p>
        <h1 class="designer-page-title">Products</h1>
        <p class="designer-page-copy">Take down listings that break marketplace rules and return them when fixed.</p>
    </header>

    <section class="designer-panel overflow-hidden">
        <div class="grid gap-3 border-b border-asonex-gold/15 p-5 sm:grid-cols-[1fr_13rem] sm:p-6">
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Search product or designer" aria-label="Search products" clearable />
            <flux:select wire:model.live="status" aria-label="Filter by product status">
                <flux:select.option value="">All statuses</flux:select.option>
                <flux:select.option value="featured">Featured</flux:select.option>
                @foreach (ProductStatus::cases() as $statusOption)<flux:select.option value="{{ $statusOption->value }}">{{ $statusOption->label() }}</flux:select.option>@endforeach
            </flux:select>
        </div>

        @if ($products->isEmpty())
            <div class="px-6 py-16 text-center">
                <span class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-asonex-ivory text-asonex-emerald dark:bg-white/10 dark:text-asonex-gold"><flux:icon.shopping-bag class="size-6" /></span>
                <p class="designer-section-title mt-4 !text-xl">No products found</p>
                <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Try another search or status.</p>
            </div>
        @else
            <div class="divide-y divide-asonex-gold/15">
                @foreach ($products as $product)
                    <div wire:key="product-{{ $product->id }}" class="flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
                        <div class="flex min-w-0 items-center gap-4">
                            <span class="size-16 shrink-0 overflow-hidden rounded-xl bg-asonex-ivory dark:bg-white/10">@if ($product->primaryImage)<img src="{{ asset('storage/'.$product->primaryImage->path) }}" alt="" class="size-full object-cover" loading="lazy" />@endif</span>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2"><h2 class="font-semibold text-asonex-charcoal dark:text-white">{{ $product->name }}</h2><span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $product->status === ProductStatus::TakenDown ? 'bg-red-100 text-red-800' : 'bg-asonex-ivory text-asonex-wine dark:bg-white/10 dark:text-asonex-gold' }}">{{ $product->status->label() }}</span></div>
                                <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ $product->designerProfile->brand_name }} · {{ $product->category->name }} · {{ $product->formattedPrice() }}</p>
                                @if ($product->takedown_reason)<p class="mt-1 text-sm text-red-700 dark:text-red-300">Reason: {{ $product->takedown_reason }}</p>@endif
                            </div>
                        </div>
                        <div class="flex shrink-0 flex-wrap gap-2">
                            @if ($product->status === ProductStatus::Published)
                                <a href="{{ route('products.show', $product) }}" target="_blank" class="designer-button-outline">View</a>
                                <button type="button" wire:click="feature({{ $product->id }}, {{ $product->featured_at ? 'false' : 'true' }})" wire:loading.attr="disabled" aria-pressed="{{ $product->featured_at ? 'true' : 'false' }}" class="designer-button-outline">@if ($product->featured_at)<flux:icon.star variant="solid" class="size-4 text-asonex-gold" /> Featured @else<flux:icon.star class="size-4" /> Feature @endif</button>
                                <button type="button" wire:click="confirmTakedown({{ $product->id }})" class="designer-button-danger">Take down</button>
                            @elseif ($product->status === ProductStatus::TakenDown)
                                <button type="button" wire:click="restore({{ $product->id }})" wire:confirm="Return this product to the designer as a draft?" wire:loading.attr="disabled" class="designer-button-outline">Return to draft</button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
            @if ($products->hasPages())<div class="border-t border-asonex-gold/15 p-5">{{ $products->links() }}</div>@endif
        @endif
    </section>

    <flux:modal name="take-down-product" class="!min-w-0 w-[calc(100%-2rem)] max-w-lg">
        <form wire:submit="takeDown" class="space-y-5">
            <div><h2 class="designer-section-title">Take down product</h2><p class="mt-2 text-sm leading-6 text-zinc-600 dark:text-zinc-300">Shoppers will no longer see or buy it. The designer is told the reason and cannot publish it again until it is returned.</p></div>
            <flux:textarea wire:model="reason" label="Reason" rows="4" maxlength="1000" required />
            <div class="flex justify-end gap-3">
                <flux:modal.close><button type="button" class="designer-button-outline">Cancel</button></flux:modal.close>
                <button type="submit" wire:loading.attr="disabled" class="designer-button-danger">Take down</button>
            </div>
        </form>
    </flux:modal>
</div>
