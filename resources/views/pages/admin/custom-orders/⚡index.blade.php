<?php

use App\Enums\CustomOrderAttention;
use App\Enums\CustomRequestStatus;
use App\Models\CustomRequest;
use App\Services\CustomOrderMonitor;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Custom orders')] class extends Component {
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $view = 'attention';

    #[Url]
    public string $status = '';

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'view', 'status'], true)) {
            $this->resetPage();
        }
    }

    public function show(string $view): void
    {
        $this->view = $view;
        $this->resetPage();
    }

    /** @return array<string, int> */
    public function counts(CustomOrderMonitor $monitor): array
    {
        $counts = ['attention' => $monitor->needingAttention()->count()];

        foreach (CustomOrderAttention::cases() as $attention) {
            $counts[$attention->value] = $monitor->query($attention)->count();
        }

        return [...$counts, 'all' => CustomRequest::query()->count()];
    }

    public function customRequests(CustomOrderMonitor $monitor): LengthAwarePaginator
    {
        $attention = CustomOrderAttention::tryFrom($this->view);
        $query = match (true) {
            $attention !== null => $monitor->query($attention),
            $this->view === 'all' => CustomRequest::query(),
            default => $monitor->needingAttention(),
        };

        return $query
            ->with(['user:id,name', 'designerProfile:id,brand_name', 'acceptedQuote'])
            ->when(CustomRequestStatus::tryFrom($this->status), fn ($query, CustomRequestStatus $status) => $query->where('status', $status))
            ->when(trim($this->search) !== '', function ($query): void {
                $search = '%'.trim($this->search).'%';
                $query->where(fn ($query) => $query
                    ->where('reference', 'like', $search)
                    ->orWhere('outfit_type', 'like', $search)
                    ->orWhere('contact_name', 'like', $search)
                    ->orWhereHas('designerProfile', fn ($query) => $query->where('brand_name', 'like', $search)));
            })
            ->orderBy('status_changed_at')
            ->orderBy('id')
            ->paginate(20);
    }
}; ?>

@php
    $monitor = app(CustomOrderMonitor::class);
    $counts = $this->counts($monitor);
    $customRequests = $this->customRequests($monitor);
    $reasons = $monitor->reasonsFor($customRequests->pluck('id')->all());
    $views = ['attention' => 'Needs attention', ...collect(CustomOrderAttention::cases())->mapWithKeys(fn ($attention) => [$attention->value => $attention->label()])->all(), 'all' => 'All'];
@endphp

<div class="designer-page">
    <header class="designer-page-header">
        <p class="designer-eyebrow">Marketplace operations</p>
        <h1 class="designer-page-title">Custom orders</h1>
        <p class="designer-page-copy">Find late and stuck work before customers have to complain.</p>
    </header>

    <div data-scroll-fade class="designer-panel flex gap-1 overflow-x-auto p-2 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden" role="group" aria-label="Filter custom orders">
        @foreach ($views as $key => $label)
            <button type="button" wire:key="view-{{ $key }}" wire:click="show('{{ $key }}')" aria-pressed="{{ $view === $key ? 'true' : 'false' }}" class="designer-filter-pill {{ $view === $key ? 'designer-filter-pill-active' : '' }}">{{ $label }} <span class="rounded-full px-2 py-0.5 text-xs ring-1 ring-current/30">{{ $counts[$key] }}</span></button>
        @endforeach
    </div>

    <section class="designer-panel overflow-hidden">
        <div class="grid gap-3 border-b border-asonex-gold/15 p-5 sm:grid-cols-[minmax(0,1fr)_14rem] sm:p-6">
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Search request, outfit, customer or designer" aria-label="Search custom orders" clearable />
            <flux:select wire:model.live="status" aria-label="Filter by status">
                <flux:select.option value="">All statuses</flux:select.option>
                @foreach (CustomRequestStatus::cases() as $option)<flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>@endforeach
            </flux:select>
        </div>

        @if ($customRequests->isEmpty())
            <div class="px-6 py-16 text-center">
                <span class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-asonex-ivory text-asonex-emerald dark:bg-white/10 dark:text-asonex-gold"><flux:icon.scissors class="size-6" /></span>
                <p class="designer-section-title mt-4 !text-xl">Nothing here</p>
                <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">No custom orders match this view.</p>
            </div>
        @else
            <div class="divide-y divide-asonex-gold/15">
                @foreach ($customRequests as $customRequest)
                    <a wire:key="custom-{{ $customRequest->id }}" href="{{ route('admin.custom-orders.show', $customRequest) }}" wire:navigate class="grid gap-3 p-5 transition hover:bg-asonex-ivory/60 sm:p-6 lg:grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)_auto] lg:items-center dark:hover:bg-white/5">
                        <div>
                            <div class="flex flex-wrap items-center gap-2"><h2 class="max-w-full font-semibold break-words text-asonex-charcoal dark:text-white">{{ $customRequest->outfit_type }}</h2>@foreach ($reasons[$customRequest->id] as $reason)<span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $reason->isUrgent() ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-900' }}">{{ $reason->label() }}</span>@endforeach</div>
                            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ $customRequest->reference }} · {{ $customRequest->user->name }}</p>
                        </div>
                        <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ $customRequest->designerProfile->brand_name }}<br>@if ($customRequest->dueDate())Due {{ $customRequest->dueDate()->format('d M Y') }}@else No due date @endif</p>
                        <div class="lg:text-right"><p class="text-sm font-bold text-asonex-charcoal dark:text-white">{{ $customRequest->status->label() }}</p><p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">for {{ $customRequest->status_changed_at?->diffForHumans(syntax: true) ?? 'unknown time' }}</p></div>
                    </a>
                @endforeach
            </div>
            @if ($customRequests->hasPages())<div class="border-t border-asonex-gold/15 p-5">{{ $customRequests->links() }}</div>@endif
        @endif
    </section>
</div>
