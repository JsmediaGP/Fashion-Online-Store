<x-layouts::app :title="__('Orders')">
    <div class="designer-page">
        <header class="designer-page-header">
            <div class="flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="designer-eyebrow">Order management</p>
                    <h1 class="designer-page-title">Orders</h1>
                    <p class="designer-page-copy">Track every purchase, confirm delivery costs and move paid work through fulfilment.</p>
                </div>
                <a href="{{ route('designer.studio') }}" class="designer-action-secondary" wire:navigate><flux:icon.arrow-left class="size-4" /> Studio overview</a>
            </div>
        </header>

        <div class="grid gap-4 sm:grid-cols-3">
            <div class="designer-stat-card">
                <div class="flex items-start justify-between gap-4"><span class="designer-stat-icon"><flux:icon.clipboard-document-list class="size-5" /></span><span class="designer-pill">Total</span></div>
                <p class="mt-5 text-sm font-semibold text-zinc-500 dark:text-zinc-400">All orders</p>
                <p class="mt-1 font-display text-3xl font-semibold text-asonex-charcoal dark:text-white">{{ $statusCounts->sum() }}</p>
            </div>
            <div class="designer-stat-card">
                <div class="flex items-start justify-between gap-4"><span class="designer-stat-icon"><flux:icon.truck class="size-5" /></span><span class="size-2 rounded-full bg-asonex-wine"></span></div>
                <p class="mt-5 text-sm font-semibold text-zinc-500 dark:text-zinc-400">Needs delivery quote</p>
                <p class="mt-1 font-display text-3xl font-semibold text-asonex-charcoal dark:text-white">{{ $statusCounts->get(App\Enums\OrderStatus::AwaitingDeliveryQuote->value, 0) }}</p>
            </div>
            <div class="designer-stat-card">
                <div class="flex items-start justify-between gap-4"><span class="designer-stat-icon"><flux:icon.clock class="size-5" /></span><span class="size-2 rounded-full bg-asonex-gold"></span></div>
                <p class="mt-5 text-sm font-semibold text-zinc-500 dark:text-zinc-400">Needs fulfilment</p>
                <p class="mt-1 font-display text-3xl font-semibold text-asonex-charcoal dark:text-white">{{ collect([
                    App\Enums\OrderStatus::Confirmed,
                    App\Enums\OrderStatus::Processing,
                    App\Enums\OrderStatus::Shipped,
                    App\Enums\OrderStatus::ReadyForPickup,
                ])->sum(fn ($status) => $statusCounts->get($status->value, 0)) }}</p>
            </div>
        </div>

        <section class="designer-panel overflow-hidden">
            <div data-scroll-fade class="flex gap-1 overflow-x-auto border-b border-asonex-gold/15 p-3 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden sm:px-5 sm:py-4">
                <a href="{{ route('designer.orders.index') }}" class="designer-filter-pill {{ $selectedStatus ? '' : 'designer-filter-pill-active' }}">All <span class="rounded-full ring-1 ring-current/30 px-2 py-0.5 text-xs">{{ $statusCounts->sum() }}</span></a>
                @foreach (\App\Enums\OrderStatus::cases() as $status)
                    <a href="{{ route('designer.orders.index', ['status' => $status->value]) }}" class="designer-filter-pill {{ $selectedStatus === $status ? 'designer-filter-pill-active' : '' }}">{{ $status->label() }} <span class="rounded-full ring-1 ring-current/30 px-2 py-0.5 text-xs">{{ $statusCounts->get($status->value, 0) }}</span></a>
                @endforeach
            </div>

            @if ($orders->isEmpty())
                <div class="px-6 py-16 text-center">
                    <span class="mx-auto flex size-12 items-center justify-center rounded-full bg-zinc-100 text-zinc-500 dark:text-zinc-400 dark:bg-zinc-800"><flux:icon.clipboard-document-list class="size-6" /></span>
                    <h2 class="mt-4 text-lg font-semibold text-zinc-950 dark:text-white">No orders found</h2>
                    <p class="mt-2 text-sm text-zinc-500 dark:text-zinc-400">Orders matching this status will appear here.</p>
                </div>
            @else
                <div class="divide-y divide-asonex-gold/15">
                    @foreach ($orders as $order)
                        <a href="{{ route('designer.orders.show', $order->reference) }}" class="group grid gap-4 px-5 py-5 transition hover:bg-asonex-ivory/60 sm:grid-cols-[1.2fr_1fr_1fr_auto] sm:items-center sm:px-6 dark:hover:bg-white/5">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="font-bold text-asonex-charcoal transition group-hover:text-asonex-emerald dark:text-white">{{ $order->reference }}</p>
                                    <span class="rounded-full bg-asonex-ivory px-2.5 py-1 text-xs font-bold text-asonex-wine ring-1 ring-asonex-gold/15 dark:bg-white/10 dark:text-white">{{ $order->status->label() }}</span>
                                </div>
                                <p class="mt-2 text-sm text-zinc-500 dark:text-zinc-400">{{ $order->order->contact_name }} · {{ $order->items->sum('quantity') }} {{ \Illuminate\Support\Str::plural('item', $order->items->sum('quantity')) }}</p>
                            </div>
                            <div>
                                <p class="text-sm text-zinc-500 dark:text-zinc-400">Placed</p>
                                <p class="mt-1 text-sm font-medium text-zinc-900 dark:text-white">{{ $order->order->placed_at->format('d M Y, g:i A') }}</p>
                            </div>
                            <div>
                                <p class="text-sm text-zinc-500 dark:text-zinc-400">Fulfilment</p>
                                <p class="mt-1 text-sm font-medium text-zinc-900 dark:text-white">{{ $order->fulfilment_method->label() }}</p>
                            </div>
                            <div class="sm:text-right">
                                <p class="font-extrabold text-asonex-charcoal dark:text-white">{{ $order->formattedTotal() }}</p>
                                <p class="mt-1 text-sm {{ $order->order->payment_status === \App\Enums\PaymentStatus::Paid ? 'text-emerald-700 dark:text-emerald-300' : 'text-amber-700 dark:text-amber-300' }}">{{ $order->order->payment_status->label() }}</p>
                            </div>
                        </a>
                    @endforeach
                </div>

                @if ($orders->hasPages())
                    <div class="border-t border-zinc-200 px-5 py-4 dark:border-zinc-700">{{ $orders->links() }}</div>
                @endif
            @endif
        </section>
    </div>
</x-layouts::app>
