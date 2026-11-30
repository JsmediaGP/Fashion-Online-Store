<x-layouts::account title="My orders">
    <header class="designer-page-header mb-5">
        <p class="designer-eyebrow">Purchases</p>
            <h1 class="designer-page-title">My orders</h1>
            <p class="designer-page-copy">View your purchases and fulfilment progress.</p>
    </header>
    <div class="designer-panel mb-5 overflow-hidden p-2">@include('partials.account-navigation')</div>

    <section class="overflow-hidden designer-panel">
        <div class="flex items-center justify-between border-b border-asonex-gold/20 px-5 py-4"><h2 class="designer-section-title !text-lg">Order history</h2><span class="text-sm text-black/55">{{ $orders->total() }} {{ \Illuminate\Support\Str::plural('order', $orders->total()) }}</span></div>
        @if ($orders->isEmpty())
            <div class="px-6 py-14 text-center"><span class="mx-auto flex size-12 items-center justify-center rounded-full bg-asonex-ivory text-black/55"><flux:icon.shopping-bag class="size-6" /></span><h3 class="mt-4 font-semibold">You have not placed an order yet</h3><p class="mt-2 text-sm text-black/50">Your completed checkout orders will appear here.</p><a href="{{ route('home') }}" class="mt-5 designer-button">Start shopping</a></div>
        @else
            <div class="divide-y divide-asonex-gold/15">
                @foreach ($orders as $order)
                    <a href="{{ route('account.orders.show', $order->order_number) }}" class="grid gap-4 px-5 py-5 transition hover:bg-asonex-ivory sm:grid-cols-[1.2fr_1fr_1fr_auto] sm:items-center">
                        <div><p class="text-sm text-black/55">Order number</p><p class="mt-1 font-semibold text-asonex-charcoal">{{ $order->order_number }}</p></div>
                        <div><p class="text-sm text-black/55">Placed</p><p class="mt-1 text-sm font-medium">{{ $order->placed_at->format('d M Y') }}</p></div>
                        <div><p class="text-sm text-black/55">Status</p><p class="mt-1 text-sm font-semibold text-asonex-wine">{{ $order->status->label() }}</p></div>
                        <div class="sm:text-right"><p class="font-bold">{{ $order->formattedTotal() }}</p><p class="mt-1 text-xs text-black/55">{{ $order->designer_orders_count }} {{ \Illuminate\Support\Str::plural('designer', $order->designer_orders_count) }}</p></div>
                    </a>
                @endforeach
            </div>
            @if ($orders->hasPages())<div class="border-t border-asonex-gold/20 px-5 py-4">{{ $orders->links() }}</div>@endif
        @endif
    </section>
</x-layouts::account>
