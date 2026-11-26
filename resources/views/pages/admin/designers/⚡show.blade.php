<?php

use App\Actions\Designers\ReviewDesignerApplication;
use App\Enums\DesignerApplicationStatus;
use App\Models\AuditLog;
use App\Models\DesignerApplication;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Review designer application')] class extends Component {
    public DesignerApplication $application;
    public string $notes = '';

    public function mount(DesignerApplication $designerApplication): void
    {
        $this->application = $designerApplication->load(['user', 'reviewer', 'designerProfile']);
        $this->notes = $designerApplication->review_notes ?? '';
    }

    public function approve(ReviewDesignerApplication $review): void
    {
        $review->approve($this->application, Auth::user());
        Flux::toast(variant: 'success', text: $this->application->brand_name.' has been approved.');
        $this->redirectRoute('admin.designer-applications.index', navigate: true);
    }

    public function requestChanges(ReviewDesignerApplication $review): void
    {
        $this->validate(['notes' => ['required', 'string', 'min:10', 'max:1500']]);
        $review->requestRevision($this->application, Auth::user(), $this->notes);
        Flux::toast(variant: 'success', text: 'The applicant has been asked to make changes.');
        $this->redirectRoute('admin.designer-applications.index', navigate: true);
    }

    public function reject(ReviewDesignerApplication $review): void
    {
        $this->validate(['notes' => ['required', 'string', 'min:10', 'max:1500']]);
        $review->reject($this->application, Auth::user(), $this->notes);
        Flux::toast(variant: 'success', text: 'The application has been rejected.');
        $this->redirectRoute('admin.designer-applications.index', navigate: true);
    }

    public function history()
    {
        return AuditLog::query()
            ->with('actor')
            ->where('auditable_type', $this->application->getMorphClass())
            ->where('auditable_id', $this->application->id)
            ->oldest()
            ->get();
    }
}; ?>

@php
    $isReviewable = $application->status === DesignerApplicationStatus::UnderReview;
    $badge = match ($application->status) {
        DesignerApplicationStatus::UnderReview => 'bg-amber-100 text-amber-900',
        DesignerApplicationStatus::Approved => 'bg-emerald-100 text-emerald-800',
        DesignerApplicationStatus::RevisionRequested => 'bg-orange-100 text-orange-900',
        DesignerApplicationStatus::Rejected => 'bg-red-100 text-red-800',
        default => 'bg-zinc-100 text-zinc-700',
    };
@endphp

<div class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:py-10">
    <a href="{{ route('admin.designer-applications.index') }}" class="text-sm font-semibold text-zinc-500 hover:text-zinc-950 dark:hover:text-white" wire:navigate>Designer applications</a>

    <div class="mt-6 grid gap-8 xl:grid-cols-[1fr_23rem]">
        <div class="space-y-6">
            <section class="overflow-hidden rounded-3xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                <div class="border-b border-zinc-200 p-6 sm:p-8 dark:border-zinc-700">
                    <div class="flex flex-col gap-5 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <span class="rounded-full px-3 py-1 text-sm font-semibold {{ $badge }}">{{ $application->status->label() }}</span>
                            <h1 class="mt-5 font-display text-4xl font-semibold tracking-tight text-zinc-950 dark:text-white">{{ $application->brand_name }}</h1>
                            <p class="mt-2 text-base text-zinc-500">Submitted by {{ $application->user->name }} on {{ $application->submitted_at?->format('j F Y, g:i A') }}</p>
                        </div>
                        <div class="rounded-2xl bg-zinc-100 px-4 py-3 text-right dark:bg-zinc-800">
                            <p class="text-xs font-bold uppercase tracking-[0.12em] text-zinc-500">Experience</p>
                            <p class="mt-1 text-xl font-semibold text-zinc-950 dark:text-white">{{ $application->years_experience }} years</p>
                        </div>
                    </div>
                </div>

                <div class="grid gap-x-8 gap-y-6 p-6 sm:grid-cols-2 sm:p-8">
                    <div>
                        <p class="text-sm font-medium text-zinc-500">Applicant</p>
                        <p class="mt-1 font-semibold text-zinc-950 dark:text-white">{{ $application->user->name }}</p>
                        <p class="mt-1 text-sm text-zinc-500">{{ $application->user->email }}</p>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-zinc-500">Business phone</p>
                        <p class="mt-1 font-semibold text-zinc-950 dark:text-white">{{ $application->business_phone }}</p>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-zinc-500">Studio location</p>
                        <p class="mt-1 font-semibold text-zinc-950 dark:text-white">{{ $application->city }}, {{ $application->state }}</p>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-zinc-500">Instagram</p>
                        <p class="mt-1 font-semibold text-zinc-950 dark:text-white">{{ $application->instagram_handle ?: 'Not provided' }}</p>
                    </div>
                    <div class="sm:col-span-2">
                        <p class="text-sm font-medium text-zinc-500">Categories and services</p>
                        <div class="mt-2 flex flex-wrap gap-2">
                            @foreach ($application->categories as $category)
                                <span class="rounded-full bg-zinc-100 px-3 py-1 text-sm text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">{{ $category }}</span>
                            @endforeach
                        </div>
                    </div>
                    <div class="sm:col-span-2">
                        <p class="text-sm font-medium text-zinc-500">Brand story</p>
                        <p class="mt-2 whitespace-pre-line text-base leading-7 text-zinc-700 dark:text-zinc-300">{{ $application->bio }}</p>
                    </div>
                    <div class="sm:col-span-2">
                        <p class="text-sm font-medium text-zinc-500">Portfolio</p>
                        @if ($application->portfolio_url)
                            <a href="{{ $application->portfolio_url }}" target="_blank" rel="noopener noreferrer nofollow" class="mt-2 inline-flex text-sm font-semibold text-[#70263d] underline underline-offset-4">Open portfolio in a new tab</a>
                        @else
                            <p class="mt-2 text-sm text-zinc-500">No portfolio link was provided.</p>
                        @endif
                    </div>
                </div>
            </section>

            <section class="rounded-3xl border border-zinc-200 bg-white p-6 shadow-sm sm:p-8 dark:border-zinc-700 dark:bg-zinc-900">
                <h2 class="font-display text-2xl font-semibold text-zinc-950 dark:text-white">Application history</h2>
                <div class="mt-6 space-y-6">
                    @foreach ($this->history() as $event)
                        <div class="grid grid-cols-[0.75rem_1fr] gap-4">
                            <span class="mt-1.5 size-3 rounded-full bg-[#70263d]"></span>
                            <div>
                                <p class="font-semibold text-zinc-900 dark:text-white">{{ str($event->event)->after('designer_application.')->replace('_', ' ')->headline() }}</p>
                                <p class="mt-1 text-sm text-zinc-500">{{ $event->actor?->name ?? 'System' }} · {{ $event->created_at->format('j M Y, g:i A') }}</p>
                                @if (filled(data_get($event->metadata, 'notes')))
                                    <p class="mt-2 rounded-xl bg-zinc-50 p-3 text-sm leading-6 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">{{ data_get($event->metadata, 'notes') }}</p>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        </div>

        <aside class="xl:sticky xl:top-8 xl:self-start">
            @if ($isReviewable)
                <div class="rounded-3xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                    <p class="text-sm font-bold uppercase tracking-[0.14em] text-[#8b5e3c]">Review decision</p>
                    <h2 class="mt-3 font-display text-2xl font-semibold text-zinc-950 dark:text-white">Make a careful decision</h2>
                    <p class="mt-2 text-sm leading-6 text-zinc-500">Notes are required when requesting changes or rejecting. They are visible to the applicant.</p>

                    <div class="mt-6">
                        <flux:textarea wire:model="notes" label="Review notes" rows="6" maxlength="1500" placeholder="Explain what needs to change or why the application cannot be approved." />
                    </div>

                    <div class="mt-6 space-y-3">
                        <flux:button wire:click="approve" wire:confirm="Approve this designer and create their business profile?" variant="primary" class="w-full" data-test="approve-designer">Approve designer</flux:button>
                        <flux:button wire:click="requestChanges" variant="filled" class="w-full" data-test="request-designer-changes">Request changes</flux:button>
                        <flux:button wire:click="reject" wire:confirm="Reject this designer application?" variant="danger" class="w-full" data-test="reject-designer">Reject application</flux:button>
                    </div>

                    @error('application') <p class="mt-4 text-sm font-medium text-red-600">{{ $message }}</p> @enderror
                </div>
            @else
                <div class="rounded-3xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                    <p class="text-sm font-bold uppercase tracking-[0.14em] text-[#8b5e3c]">Decision recorded</p>
                    <h2 class="mt-3 font-display text-2xl font-semibold text-zinc-950 dark:text-white">{{ $application->status->label() }}</h2>
                    @if ($application->reviewer)
                        <p class="mt-2 text-sm leading-6 text-zinc-500">Reviewed by {{ $application->reviewer->name }} on {{ $application->reviewed_at?->format('j F Y, g:i A') }}.</p>
                    @endif
                    @if ($application->review_notes)
                        <div class="mt-5 rounded-2xl bg-zinc-100 p-4 text-sm leading-6 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">{{ $application->review_notes }}</div>
                    @endif
                    @if ($application->designerProfile)
                        <p class="mt-5 text-sm text-zinc-500">A designer business profile was created automatically.</p>
                    @endif
                </div>
            @endif
        </aside>
    </div>
</div>
