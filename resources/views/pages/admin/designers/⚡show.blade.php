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
        $this->application = $designerApplication->load(['user', 'reviewer', 'designerProfile', 'registrationChecker']);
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

    public function confirmRegistration(ReviewDesignerApplication $review): void
    {
        $review->confirmRegistration($this->application, Auth::user());
        $this->application->load('registrationChecker');
        Flux::toast(variant: 'success', text: 'Business registration marked as checked.');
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

<div class="designer-page">
    <header class="designer-page-header">
        <a href="{{ route('admin.designer-applications.index') }}" class="designer-back-link" wire:navigate><flux:icon.arrow-left class="size-4" /> Designer applications</a>
        <div class="mt-5 flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            <div class="min-w-0">
                <span class="rounded-full px-3 py-1 text-xs font-bold {{ $badge }}">{{ $application->status->label() }}</span>
                <h1 class="designer-page-title break-words">{{ $application->brand_name }}</h1>
                <p class="designer-page-copy">Submitted by {{ $application->user->name }} on {{ $application->submitted_at?->format('j F Y, g:i A') }}</p>
            </div>
            <div class="w-fit shrink-0 rounded-2xl border border-white/10 bg-white/10 px-5 py-4">
                <p class="text-sm text-white/70">Experience</p>
                <p class="mt-1 text-xl font-semibold">{{ $application->years_experience }} years</p>
            </div>
        </div>
    </header>

    <div class="grid gap-6 xl:grid-cols-[1fr_23rem]">
        <div class="space-y-6">
            <section class="designer-panel overflow-hidden">
                <div class="grid gap-x-8 gap-y-6 p-6 sm:grid-cols-2 sm:p-8">
                    <div>
                        <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Applicant</p>
                        <p class="mt-1 font-semibold text-asonex-charcoal dark:text-white">{{ $application->user->name }}</p>
                        <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ $application->user->email }}</p>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Business phone</p>
                        <p class="mt-1 font-semibold text-asonex-charcoal dark:text-white">{{ $application->business_phone }}</p>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Studio location</p>
                        <p class="mt-1 font-semibold text-asonex-charcoal dark:text-white">{{ $application->city }}, {{ $application->state }}</p>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Instagram</p>
                        <p class="mt-1 font-semibold text-asonex-charcoal dark:text-white">{{ $application->instagram_handle ?: 'Not provided' }}</p>
                    </div>
                    <div class="sm:col-span-2" data-test="business-registration">
                        <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Business registration</p>
                        @if ($application->registration_type)
                            <div class="mt-2 flex flex-col gap-4 rounded-2xl border border-zinc-200 p-4 sm:flex-row sm:items-center sm:justify-between dark:border-zinc-700">
                                <div class="min-w-0">
                                    <p class="font-semibold break-words text-asonex-charcoal dark:text-white">{{ $application->registration_type->numberLabel() }}: {{ $application->registration_number }}</p>
                                    @if ($application->registration_checked_at)
                                        <p class="mt-1 text-sm text-emerald-700 dark:text-emerald-400">Checked by {{ $application->registrationChecker?->name ?? 'a former team member' }} on {{ $application->registration_checked_at->format('j M Y') }}</p>
                                    @else
                                        <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Not checked yet. Look the number up, and make sure the registered name matches {{ $application->brand_name }} or the applicant.</p>
                                    @endif
                                </div>
                                <div class="flex shrink-0 flex-wrap gap-2">
                                    <flux:button size="sm" :href="$application->registration_type->lookupUrl()" target="_blank" rel="noopener noreferrer" icon:trailing="arrow-top-right-on-square">Look it up</flux:button>
                                    @unless ($application->registration_checked_at)
                                        <flux:button size="sm" variant="primary" wire:click="confirmRegistration" wire:confirm="Confirm that this registration number belongs to {{ $application->brand_name }}?" data-test="confirm-registration">Mark as checked</flux:button>
                                    @endunless
                                </div>
                            </div>
                            @error('registration') <p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p> @enderror
                        @else
                            <p class="mt-1 font-semibold text-asonex-charcoal dark:text-white">Not registered yet</p>
                        @endif
                    </div>
                    <div class="sm:col-span-2">
                        <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Categories and services</p>
                        <div class="mt-2 flex flex-wrap gap-2">
                            @foreach ($application->categories as $category)
                                <span class="rounded-full border border-asonex-gold/20 bg-asonex-ivory px-3 py-1 text-sm text-asonex-emerald dark:bg-white/10 dark:text-zinc-200">{{ $category }}</span>
                            @endforeach
                        </div>
                    </div>
                    <div class="sm:col-span-2">
                        <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Brand story</p>
                        <p class="mt-2 whitespace-pre-line text-base leading-7 text-zinc-700 dark:text-zinc-300">{{ $application->bio }}</p>
                    </div>
                    <div class="sm:col-span-2">
                        <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Portfolio</p>
                        @if ($application->portfolio_url)
                            <a href="{{ $application->portfolio_url }}" target="_blank" rel="noopener noreferrer nofollow" class="mt-2 inline-flex text-sm font-semibold text-asonex-emerald dark:text-asonex-gold underline underline-offset-4">Open portfolio in a new tab</a>
                        @else
                            <p class="mt-2 text-sm text-zinc-500 dark:text-zinc-400">No portfolio link was provided.</p>
                        @endif
                    </div>
                </div>
            </section>

            <section class="designer-panel p-6 sm:p-8">
                <h2 class="designer-section-title">Application history</h2>
                <div class="mt-6 space-y-6">
                    @foreach ($this->history() as $event)
                        <div class="grid grid-cols-[0.75rem_1fr] gap-4">
                            <span class="mt-1.5 size-3 rounded-full bg-asonex-emerald"></span>
                            <div>
                                <p class="font-semibold text-zinc-900 dark:text-white">{{ str($event->event)->after('designer_application.')->replace('_', ' ')->headline() }}</p>
                                <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ $event->actor?->name ?? 'System' }} · {{ $event->created_at->format('j M Y, g:i A') }}</p>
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
                <div class="designer-panel p-6">
                    <p class="designer-eyebrow !text-asonex-wine dark:!text-asonex-gold">Review decision</p>
                    <h2 class="mt-3 designer-section-title">Make a careful decision</h2>
                    <p class="mt-2 text-sm leading-6 text-zinc-500 dark:text-zinc-400">Notes are required when requesting changes or rejecting. They are visible to the applicant.</p>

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
                <div class="designer-panel p-6">
                    <p class="designer-eyebrow !text-asonex-wine dark:!text-asonex-gold">Decision recorded</p>
                    <h2 class="mt-3 designer-section-title">{{ $application->status->label() }}</h2>
                    @if ($application->reviewer)
                        <p class="mt-2 text-sm leading-6 text-zinc-500 dark:text-zinc-400">Reviewed by {{ $application->reviewer->name }} on {{ $application->reviewed_at?->format('j F Y, g:i A') }}.</p>
                    @endif
                    @if ($application->review_notes)
                        <div class="mt-5 rounded-2xl bg-zinc-100 p-4 text-sm leading-6 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">{{ $application->review_notes }}</div>
                    @endif
                    @if ($application->designerProfile)
                        <p class="mt-5 text-sm text-zinc-500 dark:text-zinc-400">A designer business profile was created automatically.</p>
                    @endif
                </div>
            @endif
        </aside>
    </div>
</div>
