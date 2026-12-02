<?php

use App\Enums\CouponType;
use App\Models\Coupon;
use App\Services\AuditLogger;
use App\Services\CouponService;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Coupons')] class extends Component {
    use WithPagination;

    public string $code = '';
    public string $description = '';
    public string $type = 'percent';
    public int|string|null $value = null;
    public int|string|null $minimum_order = null;
    public int|string|null $max_redemptions = null;
    public int|string $max_per_customer = 1;
    public ?string $starts_at = null;
    public ?string $ends_at = null;

    public function create(CouponService $coupons, AuditLogger $audit): void
    {
        $this->code = $coupons->normalize($this->code);
        foreach (['minimum_order', 'max_redemptions', 'starts_at', 'ends_at'] as $field) {
            $this->{$field} = blank($this->{$field}) ? null : $this->{$field};
        }

        $data = $this->validate([
            'code' => ['required', 'string', 'min:3', 'max:40', 'regex:/^[A-Z0-9-]+$/', Rule::unique('coupons', 'code')],
            'description' => ['nullable', 'string', 'max:200'],
            'type' => ['required', Rule::enum(CouponType::class)],
            'value' => ['required', 'numeric', 'min:1', $this->type === 'percent' ? 'max:100' : 'max:1000000'],
            'minimum_order' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'max_redemptions' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'max_per_customer' => ['required', 'integer', 'min:1', 'max:100'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at', 'after:now'],
        ], ['code.regex' => 'Use letters, numbers and dashes only.']);

        $coupon = Coupon::query()->create([
            'code' => $data['code'],
            'description' => $data['description'] ?: null,
            'type' => $data['type'],
            'value' => $data['type'] === 'percent' ? (int) $data['value'] : (int) round($data['value'] * 100),
            'minimum_order_minor' => $data['minimum_order'] === null ? null : (int) round($data['minimum_order'] * 100),
            'max_redemptions' => $data['max_redemptions'],
            'max_per_customer' => $data['max_per_customer'],
            'starts_at' => $data['starts_at'],
            'ends_at' => $data['ends_at'],
            'created_by_user_id' => Auth::id(),
        ]);
        $audit->record(Auth::user(), 'coupon.created', $coupon, ['code' => $coupon->code]);
        $this->reset('code', 'description', 'value', 'minimum_order', 'max_redemptions', 'starts_at', 'ends_at');
        $this->max_per_customer = 1;

        Flux::toast(variant: 'success', text: "Coupon {$coupon->code} created.");
    }

    public function toggle(int $id, AuditLogger $audit): void
    {
        $coupon = Coupon::query()->findOrFail($id);
        $coupon->update(['is_active' => ! $coupon->is_active]);
        $audit->record(Auth::user(), $coupon->is_active ? 'coupon.activated' : 'coupon.deactivated', $coupon);
    }

    public function coupons(): LengthAwarePaginator
    {
        return Coupon::query()
            ->withCount(['redemptions as uses' => fn ($query) => $query->counted()])
            ->withSum(['redemptions as discount_total' => fn ($query) => $query->counted()], 'discount_minor')
            ->latest('id')
            ->paginate(20);
    }
}; ?>

@php($coupons = $this->coupons())

<div class="designer-page">
    <header class="designer-page-header">
        <p class="designer-eyebrow">Marketing</p>
        <h1 class="designer-page-title">Coupons</h1>
        <p class="designer-page-copy">Coupons reduce only the platform fee, so designers are always paid in full.</p>
    </header>

    <div class="grid items-start gap-6 xl:grid-cols-[22rem_minmax(0,1fr)]">
        <form wire:submit="create" class="designer-panel space-y-4 p-5 sm:p-6">
            <h2 class="designer-section-title !text-xl">New coupon</h2>
            <flux:input wire:model="code" label="Code" placeholder="WELCOME50" required />
            <flux:input wire:model="description" label="Note for the team (optional)" maxlength="200" />
            <flux:select wire:model.live="type" label="Discount">@foreach (CouponType::cases() as $option)<flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>@endforeach</flux:select>
            <flux:input wire:model="value" type="number" min="1" step="any" :label="$type === 'percent' ? 'Percent off the fee' : 'Naira off the fee'" required />
            <flux:input wire:model="minimum_order" type="number" min="0" step="any" label="Minimum items value in naira (optional)" />
            <div class="grid grid-cols-2 gap-3"><flux:input wire:model="max_redemptions" type="number" min="1" label="Total uses (optional)" /><flux:input wire:model="max_per_customer" type="number" min="1" label="Uses per customer" required /></div>
            <flux:input wire:model="starts_at" type="datetime-local" label="Starts (optional)" />
            <flux:input wire:model="ends_at" type="datetime-local" label="Ends (optional)" />
            <button type="submit" wire:loading.attr="disabled" class="designer-button w-full">Create coupon</button>
        </form>

        <section class="designer-panel overflow-hidden">
            <div class="designer-panel-header"><h2 class="designer-section-title !text-xl">All coupons</h2></div>
            <div class="divide-y divide-asonex-gold/15">
                @forelse ($coupons as $coupon)
                    <div wire:key="coupon-{{ $coupon->id }}" class="flex flex-col gap-3 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
                        <div class="min-w-0 text-sm">
                            <div class="flex flex-wrap items-center gap-2"><h3 class="font-mono text-base font-bold break-all text-asonex-charcoal dark:text-white">{{ $coupon->code }}</h3><span @class(['rounded-full px-2.5 py-1 text-xs font-bold', 'bg-emerald-100 text-emerald-800' => $coupon->is_active, 'bg-zinc-200 text-zinc-700' => ! $coupon->is_active])>{{ $coupon->is_active ? 'Active' : 'Off' }}</span></div>
                            <p class="mt-1 text-zinc-600 dark:text-zinc-300">{{ $coupon->summary() }}@if ($coupon->minimum_order_minor) · items from ₦{{ number_format($coupon->minimum_order_minor / 100) }}@endif</p>
                            <p class="mt-1 text-zinc-500 dark:text-zinc-400">Used {{ $coupon->uses }}{{ $coupon->max_redemptions ? ' of '.$coupon->max_redemptions : '' }} times · ₦{{ number_format((int) $coupon->discount_total / 100, 2) }} given · {{ $coupon->max_per_customer }} per customer @if ($coupon->ends_at) · ends {{ $coupon->ends_at->format('d M Y, g:i A') }}@endif</p>
                            @if ($coupon->description)<p class="mt-1 text-zinc-500 dark:text-zinc-400">{{ $coupon->description }}</p>@endif
                        </div>
                        <button type="button" wire:click="toggle({{ $coupon->id }})" class="{{ $coupon->is_active ? 'designer-button-danger' : 'designer-button-outline' }} shrink-0">{{ $coupon->is_active ? 'Turn off' : 'Turn on' }}</button>
                    </div>
                @empty
                    <p class="px-6 py-16 text-center text-sm text-zinc-500 dark:text-zinc-400">No coupons yet.</p>
                @endforelse
            </div>
            @if ($coupons->hasPages())<div class="border-t border-asonex-gold/15 p-5">{{ $coupons->links() }}</div>@endif
        </section>
    </div>
</div>
