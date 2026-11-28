<x-layouts::app :title="__('Orders')">
    <div class="mx-auto w-full max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:py-10">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-sm font-bold uppercase tracking-[0.16em] text-[#6A0D2B]">Order management</p>
                <h1 class="mt-2 font-display text-4xl font-semibold tracking-tight text-zinc-950 dark:text-white">Orders</h1>
                <p class="mt-2 text-base text-zinc-600 dark:text-zinc-300">Review purchases and move every paid order through fulfilment.</p>
            </div>
            <flux:button :href="route('designer.studio')" variant="ghost" wire:navigate>Back to studio</flux:button>
        </header>

        <div class="grid gap-4 sm:grid-cols-3">
            <div class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
                <p class="text-sm font-medium text-zinc-500">All orders</p>
                <p class="mt-3 text-3xl font-semibold text-zinc-950 dark:text-white">{{ $statusCounts->sum() }}</p>
            </div>
            <div class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
                <p class="text-sm font-medium text-zinc-500">Needs delivery quote</p>
                <p class="mt-3 text-3xl font-semibold text-zinc-950 dark:text-white">{{ $statusCounts->get(App\Enums\OrderStatus::AwaitingDeliveryQuote->value, 0) }}</p>
            </div>
            <div class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
                <p class="text-sm font-medium text-zinc-500">Needs fulfilment</p>
                <p class="mt-3 text-3xl font-semibold text-zinc-950 dark:text-white">{{ collect([
                    App\Enums\OrderStatus::Confirmed,
                    App\Enums\OrderStatus::Processing,
                    App\Enums\OrderStatus::Shipped,
                    App\Enums\OrderStatus::ReadyForPickup,
                ])->sum(fn ($status) => $statusCounts->get($status->value, 0)) }}</p>
            </div>
        </div>

        <section class="overflow-hidden rounded-3xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
            <div class="flex gap-2 overflow-x-auto border-b border-zinc-200 px-5 py-4 dark:border-zinc-700">
                <a href="{{ route('designer.orders.index') }}" class="shrink-0 rounded-full px-4 py-2 text-sm font-semibold {{ $selectedStatus ? 'bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300' : 'bg-[#0B3D2E] text-white' }}">All</a>
                @foreach (\App\Enums\OrderStatus::cases() as $status)
                    <a href="{{ route('designer.orders.index', ['status' => $status->value]) }}" class="shrink-0 rounded-full px-4 py-2 text-sm font-semibold {{ $selectedStatus === $status ? 'bg-[#0B3D2E] text-white' : 'bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300' }}">{{ $status->label() }}</a>
                @endforeach
            </div>

            @if ($orders->isEmpty())
                <div class="px-6 py-16 text-center">
                    <span class="mx-auto flex size-12 items-center justify-center rounded-full bg-zinc-100 text-zinc-400 dark:bg-zinc-800"><flux:icon.clipboard-document-list class="size-6" /></span>
                    <h2 class="mt-4 text-lg font-semibold text-zinc-950 dark:text-white">No orders found</h2>
                    <p class="mt-2 text-sm text-zinc-500">Orders matching this status will appear here.</p>
                </div>
            @else
                <div class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @foreach ($orders as $order)
                        <a href="{{ route('designer.orders.show', $order->reference) }}" class="grid gap-4 px-5 py-5 transition hover:bg-zinc-50 sm:grid-cols-[1.2fr_1fr_1fr_auto] sm:items-center dark:hover:bg-zinc-800/60">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="font-semibold text-zinc-950 dark:text-white">{{ $order->reference }}</p>
                                    <span class="rounded-full bg-zinc-100 px-2.5 py-1 text-xs font-semibold text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">{{ $order->status->label() }}</span>
                                </div>
                                <p class="mt-2 text-sm text-zinc-500">{{ $order->order->contact_name }} · {{ $order->items->sum('quantity') }} {{ \Illuminate\Support\Str::plural('item', $order->items->sum('quantity')) }}</p>
                            </div>
                            <div>
                                <p class="text-sm text-zinc-500">Placed</p>
                                <p class="mt-1 text-sm font-medium text-zinc-900 dark:text-white">{{ $order->order->placed_at->format('d M Y, g:i A') }}</p>
                            </div>
                            <div>
                                <p class="text-sm text-zinc-500">Fulfilment</p>
                                <p class="mt-1 text-sm font-medium text-zinc-900 dark:text-white">{{ $order->fulfilment_method->label() }}</p>
                            </div>
                            <div class="sm:text-right">
                                <p class="font-bold text-zinc-950 dark:text-white">{{ $order->formattedTotal() }}</p>
                                <p class="mt-1 text-sm {{ $order->order->payment_status === \App\Enums\PaymentStatus::Paid ? 'text-emerald-600' : 'text-amber-600' }}">{{ $order->order->payment_status->label() }}</p>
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
