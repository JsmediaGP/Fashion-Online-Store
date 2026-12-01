<?php

use App\Enums\PaymentStatus;
use App\Models\Order;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Order details')] class extends Component {
    public Order $order;

    public function mount(Order $order): void
    {
        $this->order = $order;
    }

    public function details(): Order
    {
        return $this->order->load([
            'user:id,name,email,status',
            'designerOrders.items',
            'designerOrders.deliveryQuote',
            'designerOrders.fulfilment',
            'designerOrders.customRequest:id,designer_order_id,reference,status',
            'issues' => fn ($query) => $query->latest('id'),
            'cancellationRequests' => fn ($query) => $query->with('designerOrder:id,reference')->latest(),
            ...(auth()->user()->can('view-payments') ? ['paymentTransactions' => fn ($query) => $query->latest()] : []),
        ]);
    }
}; ?>

@php($order = $this->details())

<div class="designer-page">
    <header class="designer-page-header">
        <a href="{{ route('admin.orders.index') }}" class="designer-back-link" wire:navigate><flux:icon.arrow-left class="size-4" /> Orders</a>
        <div class="mt-3 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div class="min-w-0">
                <h1 class="designer-page-title break-words !text-2xl sm:!text-3xl">{{ $order->order_number }}</h1>
                <p class="designer-page-copy">Placed {{ $order->placed_at->format('d M Y, g:i A') }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="designer-pill">{{ $order->status->label() }}</span>
                <span class="rounded-full px-3 py-1.5 text-xs font-bold {{ $order->payment_status === PaymentStatus::Paid ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-900' }}">Payment {{ strtolower($order->payment_status->label()) }}</span>
            </div>
        </div>
    </header>

    <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_21rem]">
        <div class="space-y-6">
            @foreach ($order->designerOrders as $designerOrder)
                <section wire:key="designer-order-{{ $designerOrder->id }}" class="designer-panel overflow-hidden">
                    <div class="designer-panel-header">
                        <div class="min-w-0">
                            <h2 class="designer-section-title !text-xl">{{ $designerOrder->designer_brand_name }}</h2>
                            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ $designerOrder->reference }} · {{ $designerOrder->fulfilment_method->label() }}</p>
                        </div>
                        <span class="designer-pill w-fit">{{ $designerOrder->status->label() }}</span>
                    </div>
                    <div class="divide-y divide-asonex-gold/15">
                        @foreach ($designerOrder->items as $item)
                            <div class="flex justify-between gap-4 px-5 py-4 text-sm sm:px-6">
                                <div><p class="font-semibold text-asonex-charcoal dark:text-white">{{ $item->product_name }}</p><p class="mt-1 text-zinc-500 dark:text-zinc-400">{{ $item->size }} · {{ $item->color_name }} · Qty {{ $item->quantity }}</p></div>
                                <p class="font-semibold text-asonex-charcoal dark:text-white">₦{{ number_format($item->line_total_minor / 100, 2) }}</p>
                            </div>
                        @endforeach
                    </div>
                    <dl class="grid gap-4 border-t border-asonex-gold/15 bg-asonex-ivory/50 px-5 py-4 text-sm sm:grid-cols-3 sm:px-6 dark:bg-white/5">
                        <div><dt class="text-zinc-500 dark:text-zinc-400">Total</dt><dd class="mt-1 font-bold text-asonex-charcoal dark:text-white">{{ $designerOrder->formattedTotal() }}</dd></div>
                        @if ($designerOrder->deliveryQuote)<div><dt class="text-zinc-500 dark:text-zinc-400">Delivery quote</dt><dd class="mt-1 font-bold text-asonex-charcoal dark:text-white">{{ $designerOrder->deliveryQuote->status->label() }}</dd></div>@endif
                        @if ($designerOrder->tracking_reference)<div><dt class="text-zinc-500 dark:text-zinc-400">Tracking</dt><dd class="mt-1 font-bold text-asonex-charcoal dark:text-white">{{ $designerOrder->tracking_reference }}</dd></div>@endif
                        @if ($designerOrder->payout_status)<div><dt class="text-zinc-500 dark:text-zinc-400">Payout</dt><dd class="mt-1 font-bold text-asonex-charcoal dark:text-white">{{ $designerOrder->payout_status->label() }}</dd></div>@endif
                        @if ($designerOrder->customRequest)<div><dt class="text-zinc-500 dark:text-zinc-400">Custom request</dt><dd class="mt-1 font-bold text-asonex-charcoal dark:text-white">{{ $designerOrder->customRequest->reference }}</dd></div>@endif
                        @foreach (['Confirmed' => $designerOrder->confirmed_at, 'Processing' => $designerOrder->processing_at, 'Dispatched' => $designerOrder->shipped_at, 'Ready for pickup' => $designerOrder->ready_for_pickup_at, 'Delivered' => $designerOrder->delivered_at, 'Cancelled' => $designerOrder->cancelled_at] as $label => $date)
                            @if ($date)<div><dt class="text-zinc-500 dark:text-zinc-400">{{ $label }}</dt><dd class="mt-1 font-bold text-asonex-charcoal dark:text-white">{{ $date->format('d M, g:i A') }}</dd></div>@endif
                        @endforeach
                    </dl>
                    @if ($designerOrder->cancellation_reason)<p class="border-t border-asonex-gold/15 px-5 py-4 text-sm text-red-700 sm:px-6 dark:text-red-300">Cancellation reason: {{ $designerOrder->cancellation_reason }}</p>@endif
                </section>
            @endforeach

            @can('view-payments')
                <section class="designer-panel overflow-hidden">
                    <div class="designer-panel-header"><h2 class="designer-section-title !text-xl">Payments</h2></div>
                    <div class="divide-y divide-asonex-gold/15">
                        @forelse ($order->paymentTransactions as $payment)
                            <div wire:key="payment-{{ $payment->id }}" class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 text-sm sm:px-6">
                                <div class="min-w-0"><p class="break-all font-semibold text-asonex-charcoal dark:text-white">{{ $payment->reference }}</p><p class="mt-1 text-zinc-500 dark:text-zinc-400">{{ ($payment->paid_at ?? $payment->created_at)->format('d M Y, g:i A') }}@if ($payment->failure_message) · {{ $payment->failure_message }}@endif</p></div>
                                <div class="text-right"><p class="font-bold text-asonex-charcoal dark:text-white">₦{{ number_format($payment->amount_minor / 100, 2) }}</p><p class="mt-1 text-zinc-500 dark:text-zinc-400">{{ $payment->status->label() }}</p></div>
                            </div>
                        @empty
                            <p class="px-5 py-6 text-sm text-zinc-500 sm:px-6 dark:text-zinc-400">No payment has been started.</p>
                        @endforelse
                    </div>
                </section>
            @endcan
        </div>

        <aside class="space-y-6">
            <section class="designer-panel p-5 text-sm sm:p-6">
                <h2 class="designer-section-title !text-xl">Customer</h2>
                <p class="mt-4 font-semibold text-asonex-charcoal dark:text-white">{{ $order->contact_name }}</p>
                <p class="mt-1 break-all text-zinc-500 dark:text-zinc-400">{{ $order->contact_email }}<br>{{ $order->contact_phone }}</p>
                @if ($order->address_line_one)<p class="mt-4 leading-6 text-zinc-600 dark:text-zinc-300">{{ $order->address_line_one }}@if ($order->address_line_two), {{ $order->address_line_two }}@endif<br>{{ $order->city }}, {{ $order->state }}</p>@endif
                @if ($order->customer_note)<p class="designer-notice mt-4">{{ $order->customer_note }}</p>@endif
            </section>
            <section class="designer-panel p-5 text-sm sm:p-6">
                <h2 class="designer-section-title !text-xl">Summary</h2>
                <dl class="mt-4 space-y-3">
                    <div class="flex justify-between gap-3"><dt class="text-zinc-500 dark:text-zinc-400">Items</dt><dd class="font-semibold">₦{{ number_format($order->subtotal_minor / 100, 2) }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-zinc-500 dark:text-zinc-400">Delivery</dt><dd class="font-semibold">₦{{ number_format($order->delivery_fee_minor / 100, 2) }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-zinc-500 dark:text-zinc-400">Platform fee</dt><dd class="font-semibold">₦{{ number_format($order->platform_fee_minor / 100, 2) }}</dd></div>
                    <div class="flex justify-between gap-3 border-t border-asonex-gold/15 pt-3"><dt class="font-semibold">Total</dt><dd class="font-bold">{{ $order->formattedTotal() }}</dd></div>
                </dl>
            </section>
            @if ($order->issues->isNotEmpty())
                <section class="designer-panel p-5 text-sm sm:p-6">
                    <h2 class="designer-section-title !text-xl">Problem reports</h2>
                    @foreach ($order->issues as $issue)<a wire:key="issue-{{ $issue->id }}" href="{{ route('issues.show', $issue) }}" class="mt-3 block font-bold text-asonex-emerald dark:text-asonex-gold">{{ $issue->reference }} · {{ $issue->status->label() }}</a>@endforeach
                </section>
            @endif
            @if ($order->cancellationRequests->isNotEmpty())
                <section class="designer-panel p-5 text-sm sm:p-6">
                    <h2 class="designer-section-title !text-xl">Cancellation cases</h2>
                    <ul class="mt-4 space-y-4">
                        @foreach ($order->cancellationRequests as $case)
                            <li wire:key="case-{{ $case->id }}"><p class="font-semibold">{{ $case->designerOrder->reference }} · {{ $case->status->label() }}</p><p class="mt-1 text-zinc-500 dark:text-zinc-400">{{ $case->reason }}</p></li>
                        @endforeach
                    </ul>
                    <a href="{{ route('admin.cancellation-requests.index') }}" class="designer-button-outline mt-5 w-full">Open cancellations</a>
                </section>
            @endif
        </aside>
    </div>
</div>
