<?php

use App\Models\CustomRequest;
use App\Services\CustomOrderMonitor;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Custom order')] class extends Component {
    public CustomRequest $customRequest;

    public function mount(CustomRequest $customRequest): void
    {
        $this->customRequest = $customRequest;
    }

    public function remind(CustomOrderMonitor $monitor): void
    {
        $attention = $monitor->remind($this->customRequest, Auth::user());
        $this->customRequest->refresh();

        Flux::toast(variant: 'success', text: $attention->remindsCustomer() ? 'The customer was reminded.' : 'The designer was reminded.');
    }

    public function details(): CustomRequest
    {
        return $this->customRequest
            ->load(['user:id,name,email,phone', 'designerProfile.user:id,name,email', 'acceptedQuote', 'quotes' => fn ($query) => $query->latest('version'), 'productionUpdates' => fn ($query) => $query->latest('id'), 'fittingAppointments' => fn ($query) => $query->latest('scheduled_at'), 'designerOrder.order', 'designerOrder.issues'])
            ->loadCount('messages')
            ->loadMax('messages', 'created_at');
    }
}; ?>

@php
    $monitor = app(CustomOrderMonitor::class);
    $customRequest = $this->details();
    $reasons = $monitor->reasonsFor([$customRequest->id])[$customRequest->id];
    $reminds = ($reasons[0] ?? null)?->remindsCustomer() ? 'customer' : 'designer';
@endphp

<div class="designer-page">
    <header class="designer-page-header">
        <a href="{{ route('admin.custom-orders.index') }}" class="designer-back-link" wire:navigate><flux:icon.arrow-left class="size-4" /> Custom orders</a>
        <div class="mt-3 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div class="min-w-0">
                <p class="designer-eyebrow">{{ $customRequest->reference }}</p>
                <h1 class="designer-page-title !text-2xl sm:!text-3xl">{{ $customRequest->outfit_type }}</h1>
                <p class="designer-page-copy">{{ $customRequest->designerProfile->brand_name }} for {{ $customRequest->user->name }}</p>
            </div>
            <span class="designer-pill w-fit">{{ $customRequest->status->label() }}</span>
        </div>
    </header>

    @if ($reasons !== [])
        <section class="designer-panel p-5 sm:p-6">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div><h2 class="designer-section-title !text-xl">Needs attention</h2><div class="mt-2 flex flex-wrap gap-2">@foreach ($reasons as $reason)<span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $reason->isUrgent() ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-900' }}">{{ $reason->label() }}</span>@endforeach</div>@if ($customRequest->attention_reminder_sent_at)<p class="mt-2 text-sm text-zinc-500 dark:text-zinc-400">Last reminder {{ $customRequest->attention_reminder_sent_at->diffForHumans() }}.</p>@endif</div>
                <button type="button" wire:click="remind" wire:loading.attr="disabled" wire:confirm="Send a reminder to the {{ $reminds }}?" @disabled(! $monitor->canRemind($customRequest)) class="designer-button disabled:cursor-not-allowed disabled:opacity-50">Remind the {{ $reminds }}</button>
            </div>
            @error('reminder')<p role="alert" class="mt-3 text-sm font-semibold text-red-700 dark:text-red-300">{{ $message }}</p>@enderror
        </section>
    @endif

    <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_21rem]">
        <div class="space-y-6">
            <section class="designer-panel p-5 sm:p-6">
                <h2 class="designer-section-title !text-xl">Request</h2>
                <p class="mt-3 text-sm leading-6 whitespace-pre-line text-zinc-600 dark:text-zinc-300">{{ $customRequest->description }}</p>
                <dl class="mt-5 grid gap-4 text-sm sm:grid-cols-3">
                    @foreach (['Sent' => $customRequest->submitted_at?->format('d M Y'), 'Wanted by' => $customRequest->desired_date?->format('d M Y') ?? 'Not given', 'Promised by' => $customRequest->acceptedQuote?->expected_completion_date?->format('d M Y') ?? 'Not given', 'Pieces' => $customRequest->quantity, 'Fabric' => $customRequest->fabric_source->label(), 'Receiving' => $customRequest->fulfilment_method->label()] as $label => $value)
                        <div><dt class="text-zinc-500 dark:text-zinc-400">{{ $label }}</dt><dd class="mt-1 font-semibold text-asonex-charcoal dark:text-white">{{ $value }}</dd></div>
                    @endforeach
                </dl>
                <p class="designer-notice mt-5">Measurements are private to the customer and designer.</p>
            </section>

            <section class="designer-panel overflow-hidden">
                <div class="designer-panel-header"><h2 class="designer-section-title !text-xl">Production updates</h2></div>
                <ol class="divide-y divide-asonex-gold/15">
                    @forelse ($customRequest->productionUpdates as $update)
                        <li class="px-5 py-4 text-sm sm:px-6"><p class="font-semibold text-asonex-charcoal dark:text-white">{{ $update->stage->label() }}</p><p class="mt-1 leading-6 text-zinc-600 dark:text-zinc-300">{{ $update->message }}</p><p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">{{ $update->created_at->format('d M Y, g:i A') }}@if ($update->image_path) · Photo added @endif</p></li>
                    @empty
                        <li class="px-5 py-8 text-center text-sm text-zinc-500 dark:text-zinc-400">No updates yet.</li>
                    @endforelse
                </ol>
            </section>

            <section class="designer-panel overflow-hidden">
                <div class="designer-panel-header"><h2 class="designer-section-title !text-xl">Quotes</h2></div>
                <div class="divide-y divide-asonex-gold/15">
                    @forelse ($customRequest->quotes as $quote)
                        <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 text-sm sm:px-6"><div><p class="font-semibold text-asonex-charcoal dark:text-white">Version {{ $quote->version }} · {{ ucfirst($quote->status->value) }}</p><p class="mt-1 text-zinc-500 dark:text-zinc-400">{{ $quote->production_days }} production days</p></div><p class="font-bold text-asonex-charcoal dark:text-white">{{ $quote->formattedSubtotal() }}</p></div>
                    @empty
                        <p class="px-5 py-8 text-center text-sm text-zinc-500 dark:text-zinc-400">No quote yet.</p>
                    @endforelse
                </div>
            </section>

            @if ($customRequest->fittingAppointments->isNotEmpty())
                <section class="designer-panel overflow-hidden">
                    <div class="designer-panel-header"><h2 class="designer-section-title !text-xl">Fittings</h2></div>
                    <div class="divide-y divide-asonex-gold/15">@foreach ($customRequest->fittingAppointments as $fitting)<div class="flex flex-wrap justify-between gap-3 px-5 py-4 text-sm sm:px-6"><p class="font-semibold text-asonex-charcoal dark:text-white">{{ $fitting->scheduled_at->format('d M Y, g:i A') }}</p><p class="text-zinc-500 dark:text-zinc-400">{{ str($fitting->status->value)->headline() }}</p></div>@endforeach</div>
                </section>
            @endif
        </div>

        <aside class="space-y-6">
            <section class="designer-panel p-5 text-sm sm:p-6">
                <h2 class="designer-section-title !text-xl">People</h2>
                <p class="mt-4 text-xs text-zinc-500 dark:text-zinc-400">Customer</p><p class="mt-1 font-semibold break-words text-asonex-charcoal dark:text-white">{{ $customRequest->contact_name }}</p><p class="break-all text-zinc-500 dark:text-zinc-400">{{ $customRequest->contact_email }}<br>{{ $customRequest->contact_phone }}</p>
                <p class="mt-4 text-xs text-zinc-500 dark:text-zinc-400">Designer</p><p class="mt-1 font-semibold break-words text-asonex-charcoal dark:text-white">{{ $customRequest->designerProfile->brand_name }}</p><p class="break-all text-zinc-500 dark:text-zinc-400">{{ $customRequest->designerProfile->business_email }}<br>{{ $customRequest->designerProfile->business_phone }}</p>
            </section>
            <section class="designer-panel p-5 text-sm sm:p-6">
                <h2 class="designer-section-title !text-xl">Activity</h2>
                <dl class="mt-4 space-y-3">
                    <div class="flex justify-between gap-3"><dt class="text-zinc-500 dark:text-zinc-400">Status since</dt><dd class="text-right font-semibold">{{ $customRequest->status_changed_at?->format('d M Y') ?? 'Unknown' }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-zinc-500 dark:text-zinc-400">Messages</dt><dd class="text-right font-semibold">{{ $customRequest->messages_count }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-zinc-500 dark:text-zinc-400">Last message</dt><dd class="text-right font-semibold">{{ $customRequest->messages_max_created_at ? \Illuminate\Support\Facades\Date::parse($customRequest->messages_max_created_at)->diffForHumans() : 'None' }}</dd></div>
                </dl>
                @if ($customRequest->designerOrder?->order)<a href="{{ route('admin.orders.show', $customRequest->designerOrder->order) }}" class="designer-button-outline mt-5 w-full" wire:navigate>Open order</a>@endif
                @foreach ($customRequest->designerOrder?->issues ?? [] as $issue)<a href="{{ route('issues.show', $issue) }}" class="mt-3 block font-bold text-asonex-emerald dark:text-asonex-gold">{{ $issue->reference }} · {{ $issue->status->label() }}</a>@endforeach
            </section>
        </aside>
    </div>
</div>
