<?php

use App\Models\AuditLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Audit log')] class extends Component {
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $area = '';

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'area'], true)) {
            $this->resetPage();
        }
    }

    /** @return Collection<int, string> */
    public function areas(): Collection
    {
        return AuditLog::query()->distinct()->pluck('event')
            ->map(fn (string $event): string => str($event)->before('.')->toString())
            ->unique()->sort()->values();
    }

    public function entries(): LengthAwarePaginator
    {
        return AuditLog::query()
            ->with('actor:id,name,role')
            ->when($this->area !== '' && $this->areas()->contains($this->area), fn ($query) => $query->where('event', 'like', $this->area.'.%'))
            ->when(trim($this->search) !== '', function ($query): void {
                $search = '%'.trim($this->search).'%';
                $query->where(fn ($query) => $query
                    ->where('event', 'like', $search)
                    ->orWhere('metadata', 'like', $search)
                    ->orWhereHas('actor', fn ($query) => $query->where('name', 'like', $search)->orWhere('email', 'like', $search)));
            })
            ->latest('id')
            ->paginate(30);
    }
}; ?>

@php($entries = $this->entries())

<div class="designer-page">
    <header class="designer-page-header">
        <p class="designer-eyebrow">Security</p>
        <h1 class="designer-page-title">Audit log</h1>
        <p class="designer-page-copy">A permanent record of who did what, and when.</p>
    </header>

    <section class="designer-panel overflow-hidden">
        <div class="grid gap-3 border-b border-asonex-gold/15 p-5 sm:grid-cols-[1fr_14rem] sm:p-6">
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Search action, person or detail" aria-label="Search audit log" clearable />
            <flux:select wire:model.live="area" aria-label="Filter by area">
                <flux:select.option value="">All areas</flux:select.option>
                @foreach ($this->areas() as $areaOption)<flux:select.option value="{{ $areaOption }}">{{ str($areaOption)->headline() }}</flux:select.option>@endforeach
            </flux:select>
        </div>

        @if ($entries->isEmpty())
            <div class="px-6 py-16 text-center">
                <span class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-asonex-ivory text-asonex-emerald dark:bg-white/10 dark:text-asonex-gold"><flux:icon.document-magnifying-glass class="size-6" /></span>
                <p class="designer-section-title mt-4 !text-xl">Nothing recorded yet</p>
                <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Important actions will appear here.</p>
            </div>
        @else
            <ol class="divide-y divide-asonex-gold/15">
                @foreach ($entries as $entry)
                    <li wire:key="entry-{{ $entry->id }}" class="grid gap-3 p-5 sm:grid-cols-[1fr_auto] sm:p-6">
                        <div class="min-w-0">
                            <p class="font-semibold text-asonex-charcoal dark:text-white">{{ str($entry->event)->replace('.', ' ')->headline() }}</p>
                            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ $entry->actor ? $entry->actor->name.' ('.$entry->actor->role->label().')' : 'System' }} · {{ class_basename((string) $entry->auditable_type) }} #{{ $entry->auditable_id }}@if ($entry->ip_address) · {{ $entry->ip_address }}@endif</p>
                            @if (filled($entry->metadata))
                                <dl class="mt-3 flex flex-wrap gap-x-5 gap-y-1 text-sm">
                                    @foreach ($entry->metadata as $key => $value)
                                        @if (filled($value))<div class="min-w-0 break-words"><dt class="inline text-zinc-500 dark:text-zinc-400">{{ str($key)->before('_minor')->headline() }}:</dt> <dd class="inline font-medium">{{ str($key)->endsWith('_minor') ? '₦'.number_format(((int) $value) / 100, 2) : (is_scalar($value) ? $value : json_encode($value)) }}</dd></div>@endif
                                    @endforeach
                                </dl>
                            @endif
                        </div>
                        <time class="text-sm text-zinc-500 dark:text-zinc-400" datetime="{{ $entry->created_at->toIso8601String() }}">{{ $entry->created_at->format('d M Y, g:i A') }}</time>
                    </li>
                @endforeach
            </ol>
            @if ($entries->hasPages())<div class="border-t border-asonex-gold/15 p-5">{{ $entries->links() }}</div>@endif
        @endif
    </section>
</div>
