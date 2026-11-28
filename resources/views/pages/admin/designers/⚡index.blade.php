<?php

use App\Enums\DesignerApplicationStatus;
use App\Models\DesignerApplication;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Designer applications')] class extends Component {
    use WithPagination;

    #[Url]
    public string $status = 'under_review';

    #[Url]
    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function setStatus(string $status): void
    {
        $allowed = ['all', ...array_map(fn (DesignerApplicationStatus $item): string => $item->value, DesignerApplicationStatus::cases())];

        if (in_array($status, $allowed, true)) {
            $this->status = $status;
            $this->resetPage();
        }
    }

    /** @return array<string, int> */
    public function counts(): array
    {
        return [
            'under_review' => DesignerApplication::where('status', DesignerApplicationStatus::UnderReview)->count(),
            'revision_requested' => DesignerApplication::where('status', DesignerApplicationStatus::RevisionRequested)->count(),
            'approved' => DesignerApplication::where('status', DesignerApplicationStatus::Approved)->count(),
            'rejected' => DesignerApplication::where('status', DesignerApplicationStatus::Rejected)->count(),
            'all' => DesignerApplication::count(),
        ];
    }

    public function applications(): LengthAwarePaginator
    {
        return DesignerApplication::query()
            ->with(['user', 'reviewer'])
            ->when($this->status !== 'all', fn ($query) => $query->where('status', $this->status))
            ->when(trim($this->search) !== '', function ($query): void {
                $search = '%'.trim($this->search).'%';
                $query->where(function ($query) use ($search): void {
                    $query->where('brand_name', 'like', $search)
                        ->orWhere('city', 'like', $search)
                        ->orWhere('state', 'like', $search)
                        ->orWhereHas('user', fn ($query) => $query
                            ->where('name', 'like', $search)
                            ->orWhere('email', 'like', $search));
                });
            })
            ->orderByRaw("CASE WHEN status = 'under_review' THEN 0 ELSE 1 END")
            ->latest('submitted_at')
            ->paginate(10);
    }
}; ?>

@php
    $counts = $this->counts();
    $applications = $this->applications();
    $filters = [
        'under_review' => 'Needs review',
        'revision_requested' => 'Changes requested',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
        'all' => 'All applications',
    ];
@endphp

<div class="mx-auto w-full max-w-7xl space-y-8 px-4 py-8 sm:px-6 lg:py-10">
    <header class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-sm font-bold uppercase tracking-[0.16em] text-[#6A0D2B]">Marketplace operations</p>
            <h1 class="mt-2 font-display text-4xl font-semibold tracking-tight text-zinc-950 dark:text-white">Designer applications</h1>
            <p class="mt-2 text-base text-zinc-600 dark:text-zinc-300">Review every designer before they can open a studio or sell.</p>
        </div>
        <div class="rounded-2xl bg-[#1B1B1B] px-5 py-4 text-white">
            <p class="text-sm text-white/60">Awaiting decision</p>
            <p class="mt-1 text-3xl font-semibold">{{ $counts['under_review'] }}</p>
        </div>
    </header>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        @foreach ($filters as $value => $label)
            <button wire:click="setStatus('{{ $value }}')" type="button" class="rounded-2xl border p-4 text-left transition {{ $status === $value ? 'border-[#0B3D2E] bg-[#fbf5f8] ring-1 ring-[#0B3D2E] dark:bg-rose-950/20' : 'border-zinc-200 bg-white hover:border-zinc-400 dark:border-zinc-700 dark:bg-zinc-900' }}">
                <span class="block text-sm font-medium {{ $status === $value ? 'text-[#0B3D2E] dark:text-rose-300' : 'text-zinc-500' }}">{{ $label }}</span>
                <span class="mt-2 block text-2xl font-semibold text-zinc-950 dark:text-white">{{ $counts[$value] }}</span>
            </button>
        @endforeach
    </div>

    <section class="overflow-hidden rounded-3xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
        <div class="border-b border-zinc-200 p-5 sm:p-6 dark:border-zinc-700">
            <div class="max-w-md">
                <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Search brand, applicant or location" clearable />
            </div>
        </div>

        @if ($applications->isEmpty())
            <div class="px-6 py-16 text-center">
                <div class="mx-auto flex size-12 items-center justify-center rounded-full bg-zinc-100 text-zinc-500 dark:bg-zinc-800">
                    <flux:icon.document-text class="size-6" />
                </div>
                <h2 class="mt-4 font-display text-2xl font-semibold text-zinc-950 dark:text-white">No applications found</h2>
                <p class="mt-2 text-sm text-zinc-500">Try another status or clear your search.</p>
            </div>
        @else
            <div class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @foreach ($applications as $application)
                    @php
                        $badge = match ($application->status) {
                            DesignerApplicationStatus::UnderReview => 'bg-amber-100 text-amber-900',
                            DesignerApplicationStatus::Approved => 'bg-emerald-100 text-emerald-800',
                            DesignerApplicationStatus::RevisionRequested => 'bg-orange-100 text-orange-900',
                            DesignerApplicationStatus::Rejected => 'bg-red-100 text-red-800',
                            default => 'bg-zinc-100 text-zinc-700',
                        };
                    @endphp
                    <a href="{{ route('admin.designer-applications.show', $application) }}" class="grid gap-4 p-5 transition hover:bg-zinc-50 sm:grid-cols-[1fr_auto] sm:items-center sm:p-6 dark:hover:bg-zinc-800/60" wire:navigate>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-3">
                                <h2 class="truncate text-lg font-semibold text-zinc-950 dark:text-white">{{ $application->brand_name }}</h2>
                                <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $badge }}">{{ $application->status->label() }}</span>
                            </div>
                            <p class="mt-1 text-sm text-zinc-500">{{ $application->user->name }} · {{ $application->user->email }}</p>
                            <div class="mt-3 flex flex-wrap gap-x-5 gap-y-1 text-sm text-zinc-500">
                                <span>{{ $application->city }}, {{ $application->state }}</span>
                                <span>{{ $application->years_experience }} years experience</span>
                                <span>Submitted {{ $application->submitted_at?->diffForHumans() }}</span>
                            </div>
                        </div>
                        <span class="text-sm font-semibold text-[#0B3D2E]">Review application</span>
                    </a>
                @endforeach
            </div>

            @if ($applications->hasPages())
                <div class="border-t border-zinc-200 p-5 dark:border-zinc-700">{{ $applications->links() }}</div>
            @endif
        @endif
    </section>
</div>
