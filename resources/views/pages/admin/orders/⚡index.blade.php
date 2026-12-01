<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Orders')] class extends Component {
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $status = '';

    #[Url]
    public string $payment = '';

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'status', 'payment'], true)) {
            $this->resetPage();
        }
    }

    public function orders(): LengthAwarePaginator
    {
        return Order::query()
            ->with('designerOrders:id,order_id,designer_brand_name')
            ->when(OrderStatus::tryFrom($this->status), fn ($query, OrderStatus $status) => $query->where('status', $status))
            ->when(PaymentStatus::tryFrom($this->payment), fn ($query, PaymentStatus $payment) => $query->where('payment_status', $payment))
            ->when(trim($this->search) !== '', function ($query): void {
                $search = '%'.trim($this->search).'%';
                $query->where(fn ($query) => $query
                    ->where('order_number', 'like', $search)
                    ->orWhere('contact_name', 'like', $search)
                    ->orWhere('contact_email', 'like', $search)
                    ->orWhere('contact_phone', 'like', $search)
                    ->orWhereHas('designerOrders', fn ($query) => $query
                        ->where('designer_brand_name', 'like', $search)
                        ->orWhere('reference', 'like', $search)));
            })
            ->latest('placed_at')
            ->latest('id')
            ->paginate(20);
    }
}; ?>

@php($orders = $this->orders())

<div class="designer-page">
    <header class="designer-page-header">
        <p class="designer-eyebrow">Marketplace operations</p>
        <h1 class="designer-page-title">Orders</h1>
        <p class="designer-page-copy">Look up any order to help a customer or designer.</p>
    </header>

    <section class="designer-panel overflow-hidden">
        <div class="grid gap-3 border-b border-asonex-gold/15 p-5 sm:grid-cols-[1fr_13rem_11rem] sm:p-6">
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Search order, customer or designer" aria-label="Search orders" clearable />
            <flux:select wire:model.live="status" aria-label="Filter by order status">
                <flux:select.option value="">All statuses</flux:select.option>
                @foreach (OrderStatus::cases() as $statusOption)<flux:select.option value="{{ $statusOption->value }}">{{ $statusOption->label() }}</flux:select.option>@endforeach
            </flux:select>
            <flux:select wire:model.live="payment" aria-label="Filter by payment status">
                <flux:select.option value="">All payments</flux:select.option>
                @foreach (PaymentStatus::cases() as $paymentOption)<flux:select.option value="{{ $paymentOption->value }}">{{ $paymentOption->label() }}</flux:select.option>@endforeach
            </flux:select>
        </div>

        @if ($orders->isEmpty())
            <div class="px-6 py-16 text-center">
                <span class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-asonex-ivory text-asonex-emerald dark:bg-white/10 dark:text-asonex-gold"><flux:icon.clipboard-document-list class="size-6" /></span>
                <p class="designer-section-title mt-4 !text-xl">No orders found</p>
                <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Try another search or clear the filters.</p>
            </div>
        @else
            <div class="divide-y divide-asonex-gold/15">
                @foreach ($orders as $order)
                    <a wire:key="order-{{ $order->id }}" href="{{ route('admin.orders.show', $order) }}" class="grid gap-3 p-5 transition hover:bg-asonex-ivory/60 sm:grid-cols-[1.4fr_1fr_auto] sm:items-center sm:p-6 dark:hover:bg-white/5" wire:navigate>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="font-semibold text-asonex-charcoal dark:text-white">{{ $order->order_number }}</h2>
                                <span class="rounded-full px-2.5 py-1 text-xs font-bold bg-asonex-ivory text-asonex-wine dark:bg-white/10 dark:text-asonex-gold">{{ $order->status->label() }}</span>
                            </div>
                            <p class="mt-1 break-words text-sm text-zinc-500 dark:text-zinc-400">{{ $order->contact_name }} · {{ $order->contact_email }}</p>
                        </div>
                        <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ $order->designerOrders->pluck('designer_brand_name')->unique()->join(', ') }}<br>{{ $order->placed_at->format('d M Y, g:i A') }}</p>
                        <div class="sm:text-right">
                            <p class="font-bold text-asonex-charcoal dark:text-white">{{ $order->formattedTotal() }}</p>
                            <span class="mt-1 inline-flex rounded-full px-2.5 py-1 text-xs font-bold {{ $order->payment_status === PaymentStatus::Paid ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-900' }}">{{ $order->payment_status->label() }}</span>
                        </div>
                    </a>
                @endforeach
            </div>
            @if ($orders->hasPages())<div class="border-t border-asonex-gold/15 p-5">{{ $orders->links() }}</div>@endif
        @endif
    </section>
</div>
