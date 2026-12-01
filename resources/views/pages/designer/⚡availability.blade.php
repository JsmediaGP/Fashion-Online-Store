<?php

use App\Models\DesignerProfile;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Availability')] class extends Component {
    public bool $is_accepting_orders = true;
    public int|string|null $custom_order_limit = null;
    public ?string $away_from = null;
    public ?string $away_until = null;
    public string $availability_note = '';

    public function mount(): void
    {
        $this->fill([
            'is_accepting_orders' => $this->profile->is_accepting_orders,
            'custom_order_limit' => $this->profile->custom_order_limit,
            'away_from' => $this->profile->away_from?->toDateString(),
            'away_until' => $this->profile->away_until?->toDateString(),
            'availability_note' => $this->profile->availability_note ?? '',
        ]);
    }

    #[Computed]
    public function profile(): DesignerProfile
    {
        return Auth::user()->designerProfile()->firstOrFail();
    }

    public function save(): void
    {
        foreach (['custom_order_limit', 'away_from', 'away_until'] as $field) {
            $this->{$field} = blank($this->{$field}) ? null : $this->{$field};
        }

        $data = $this->validate([
            'is_accepting_orders' => ['boolean'],
            'custom_order_limit' => ['nullable', 'integer', 'min:1', 'max:100'],
            'away_from' => ['nullable', 'required_with:away_until', 'date_format:Y-m-d'],
            'away_until' => ['nullable', 'required_with:away_from', 'date_format:Y-m-d', 'after_or_equal:away_from', 'after_or_equal:today'],
            'availability_note' => ['nullable', 'string', 'max:200'],
        ], [
            'away_from.required_with' => 'Choose the first day you are away.',
            'away_until.required_with' => 'Choose the last day you are away.',
            'away_until.after_or_equal' => 'The last day must be today or later, and not before the first day.',
        ]);

        $this->profile->update([...$data, 'availability_note' => $data['availability_note'] ?: null]);
        unset($this->profile);

        Flux::toast(variant: 'success', text: 'Availability saved.');
    }

    public function clearDaysOff(): void
    {
        $this->profile->update(['away_from' => null, 'away_until' => null]);
        $this->away_from = $this->away_until = null;
        unset($this->profile);

        Flux::toast(variant: 'success', text: 'Days off removed.');
    }
}; ?>

@php
    $profile = $this->profile;
    $workload = $profile->customWorkload();
    $blocker = $profile->customRequestBlocker();
@endphp

<div class="designer-page">
    <header class="designer-page-header">
        <p class="designer-eyebrow">Your workload</p>
        <h1 class="designer-page-title">Availability</h1>
        <p class="designer-page-copy">Take only the work you can finish on time.</p>
    </header>

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="designer-stat-card"><p class="text-sm font-semibold text-zinc-500 dark:text-zinc-400">Shop orders</p><p class="mt-1 font-display text-xl font-semibold text-asonex-charcoal dark:text-white">{{ $profile->isSellingNow() ? 'Open' : 'Closed' }}</p></div>
        <div class="designer-stat-card"><p class="text-sm font-semibold text-zinc-500 dark:text-zinc-400">New custom requests</p><p class="mt-1 font-display text-xl font-semibold text-asonex-charcoal dark:text-white">{{ $blocker === null ? 'Open' : 'Closed' }}</p></div>
        <div class="designer-stat-card"><p class="text-sm font-semibold text-zinc-500 dark:text-zinc-400">Custom pieces in progress</p><p class="mt-1 font-display text-xl font-semibold text-asonex-charcoal dark:text-white">{{ $workload }}@if ($profile->custom_order_limit !== null) of {{ $profile->custom_order_limit }}@endif</p></div>
    </div>

    @if (! $profile->canTakeOrders())
        <div class="designer-notice">Publish your storefront and add your bank details before customers can order.</div>
    @elseif ($blocker !== null && $profile->offers_custom_orders)
        <div class="designer-notice">Customers see: “{{ $blocker }}”</div>
    @endif

    <form wire:submit="save" class="space-y-6">
        <section class="designer-panel p-5 sm:p-7">
            <h2 class="designer-section-title !text-xl">Taking orders</h2>
            <label class="mt-4 flex items-start gap-3 rounded-2xl border border-asonex-gold/20 p-4">
                <input type="checkbox" wire:model="is_accepting_orders" class="mt-0.5 size-5 shrink-0 accent-asonex-emerald">
                <span><span class="block font-semibold text-asonex-charcoal dark:text-white">I am taking new orders</span><span class="mt-1 block text-sm leading-6 text-zinc-500 dark:text-zinc-400">Turn this off to pause shop orders and custom requests. Your products stay visible, and you must still finish current orders.</span></span>
            </label>
        </section>

        <section class="designer-panel p-5 sm:p-7">
            <h2 class="designer-section-title !text-xl">Days off</h2>
            <p class="mt-1 text-sm leading-6 text-zinc-500 dark:text-zinc-400">Custom requests close on these days. Shop orders stay open, and customers are told you will handle them when you return.</p>
            <div class="mt-5 grid gap-5 sm:grid-cols-2">
                <flux:input wire:model="away_from" type="date" label="First day away" />
                <flux:input wire:model="away_until" type="date" label="Last day away" />
            </div>
            @if ($profile->away_from)<button type="button" wire:click="clearDaysOff" class="inline-flex min-h-11 items-center text-sm font-semibold text-red-700 dark:text-red-400">Remove days off</button>@endif
        </section>

        <section class="designer-panel p-5 sm:p-7">
            <h2 class="designer-section-title !text-xl">Custom order limit</h2>
            <p class="mt-1 text-sm leading-6 text-zinc-500 dark:text-zinc-400">New requests close when this many paid custom pieces are in progress. Leave it empty for no limit.</p>
            <div class="mt-5 max-w-xs"><flux:input wire:model="custom_order_limit" type="number" min="1" max="100" label="Most pieces at once" /></div>
        </section>

        <section class="designer-panel p-5 sm:p-7">
            <flux:textarea wire:model="availability_note" label="Note for customers (optional)" description="Shown on your page when you are paused or away." rows="2" maxlength="200" />
        </section>

        <div class="flex justify-end"><button type="submit" wire:loading.attr="disabled" class="designer-button w-full sm:w-auto">Save availability</button></div>
    </form>
</div>
