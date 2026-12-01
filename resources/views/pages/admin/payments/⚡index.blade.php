<?php

use App\Enums\PaymentTransactionStatus;
use App\Models\PaymentTransaction;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Payments')] class extends Component {
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $status = '';

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'status'], true)) {
            $this->resetPage();
        }
    }

    /** @return array{collected_minor: int, failed: int, duplicates: int} */
    public function summary(): array
    {
        return [
            'collected_minor' => (int) PaymentTransaction::query()->where('status', PaymentTransactionStatus::Successful)->sum('amount_minor'),
            'failed' => PaymentTransaction::query()->where('status', PaymentTransactionStatus::Failed)->count(),
            'duplicates' => $this->ordersPaidTwice()->count(),
        ];
    }

    /** @return Collection<int, int> */
    public function ordersPaidTwice(): Collection
    {
        return PaymentTransaction::query()
            ->where('status', PaymentTransactionStatus::Successful)
            ->groupBy('order_id')
            ->havingRaw('count(*) > 1')
            ->pluck('order_id');
    }

    public function payments(): LengthAwarePaginator
    {
        return PaymentTransaction::query()
            ->with('order:id,order_number,contact_name,payment_status')
            ->when(PaymentTransactionStatus::tryFrom($this->status), fn ($query, PaymentTransactionStatus $status) => $query->where('status', $status))
            ->when(trim($this->search) !== '', function ($query): void {
                $search = '%'.trim($this->search).'%';
                $query->where(fn ($query) => $query
                    ->where('reference', 'like', $search)
                    ->orWhere('payer_email', 'like', $search)
                    ->orWhereHas('order', fn ($query) => $query->where('order_number', 'like', $search)));
            })
            ->latest('id')
            ->paginate(20);
    }
}; ?>

@php
    $payments = $this->payments();
    $summary = $this->summary();
    $ordersPaidTwice = $this->ordersPaidTwice();
@endphp

<div class="designer-page">
    <header class="designer-page-header">
        <p class="designer-eyebrow">Finance</p>
        <h1 class="designer-page-title">Payments</h1>
        <p class="designer-page-copy">Check what Paystack collected and spot failed or repeated payments.</p>
    </header>

    <div class="grid gap-4 md:grid-cols-3">
        <div class="designer-stat-card"><p class="text-sm font-semibold text-zinc-500 dark:text-zinc-400">Collected</p><p class="mt-1 font-display text-xl font-semibold text-asonex-charcoal xl:text-2xl dark:text-white">₦{{ number_format($summary['collected_minor'] / 100, 2) }}</p></div>
        <div class="designer-stat-card"><p class="text-sm font-semibold text-zinc-500 dark:text-zinc-400">Failed payments</p><p class="mt-1 font-display text-xl font-semibold text-asonex-charcoal xl:text-2xl dark:text-white">{{ number_format($summary['failed']) }}</p></div>
        <div class="designer-stat-card"><p class="text-sm font-semibold text-zinc-500 dark:text-zinc-400">Orders paid twice</p><p class="mt-1 font-display text-2xl font-semibold {{ $summary['duplicates'] > 0 ? 'text-red-700 dark:text-red-300' : 'text-asonex-charcoal dark:text-white' }}">{{ number_format($summary['duplicates']) }}</p></div>
    </div>

    <section class="designer-panel overflow-hidden">
        <div class="grid gap-3 border-b border-asonex-gold/15 p-5 sm:grid-cols-[1fr_13rem] sm:p-6">
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Search reference, order or payer email" aria-label="Search payments" clearable />
            <flux:select wire:model.live="status" aria-label="Filter by payment status">
                <flux:select.option value="">All statuses</flux:select.option>
                @foreach (PaymentTransactionStatus::cases() as $statusOption)<flux:select.option value="{{ $statusOption->value }}">{{ $statusOption->label() }}</flux:select.option>@endforeach
            </flux:select>
        </div>

        @if ($payments->isEmpty())
            <div class="px-6 py-16 text-center">
                <span class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-asonex-ivory text-asonex-emerald dark:bg-white/10 dark:text-asonex-gold"><flux:icon.credit-card class="size-6" /></span>
                <p class="designer-section-title mt-4 !text-xl">No payments found</p>
                <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Try another search or clear the filter.</p>
            </div>
        @else
            <div class="divide-y divide-asonex-gold/15">
                @foreach ($payments as $payment)
                    <a wire:key="payment-{{ $payment->id }}" href="{{ route('admin.orders.show', $payment->order) }}" class="grid gap-3 p-5 transition hover:bg-asonex-ivory/60 sm:grid-cols-[1.4fr_1fr_auto] sm:items-center sm:p-6 dark:hover:bg-white/5" wire:navigate>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="break-all font-semibold text-asonex-charcoal dark:text-white">{{ $payment->reference }}</h2>
                                @if ($payment->status === PaymentTransactionStatus::Successful && $ordersPaidTwice->contains($payment->order_id))<span class="rounded-full px-2.5 py-1 text-xs font-bold bg-red-100 text-red-800">Paid twice</span>@endif
                            </div>
                            <p class="mt-1 text-sm break-words text-zinc-500 dark:text-zinc-400">{{ $payment->order->order_number }} · {{ $payment->payer_email ?? $payment->order->contact_name }}</p>
                            @if ($payment->failure_message)<p class="mt-1 text-sm text-red-700 dark:text-red-300">{{ $payment->failure_message }}</p>@endif
                        </div>
                        <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ ($payment->paid_at ?? $payment->created_at)->format('d M Y, g:i A') }}</p>
                        <div class="sm:text-right"><p class="font-bold text-asonex-charcoal dark:text-white">₦{{ number_format($payment->amount_minor / 100, 2) }}</p><span @class(['mt-1 inline-flex rounded-full px-2.5 py-1 text-xs font-bold', 'bg-emerald-100 text-emerald-800' => $payment->status === PaymentTransactionStatus::Successful, 'bg-red-100 text-red-800' => $payment->status === PaymentTransactionStatus::Failed, 'bg-amber-100 text-amber-900' => ! in_array($payment->status, [PaymentTransactionStatus::Successful, PaymentTransactionStatus::Failed], true)])>{{ $payment->status->label() }}</span></div>
                    </a>
                @endforeach
            </div>
            @if ($payments->hasPages())<div class="border-t border-asonex-gold/15 p-5">{{ $payments->links() }}</div>@endif
        @endif
    </section>
</div>
