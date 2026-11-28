<x-layouts::account title="My orders">
    <div class="mb-5 rounded-md bg-white px-5 py-5 shadow-sm sm:px-6"><h1 class="text-2xl font-semibold text-[#1B1B1B]">My orders</h1><p class="mt-1 text-base text-black/55">View your purchases and fulfilment progress.</p></div>
    <div class="mb-5 overflow-hidden rounded-md bg-white shadow-sm"><div class="px-3 sm:px-5">@include('partials.account-navigation')</div></div>

    <section class="overflow-hidden rounded-md bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-black/10 px-5 py-4"><h2 class="font-semibold uppercase text-[#1B1B1B]">Order history</h2><span class="text-sm text-black/45">{{ $orders->total() }} {{ \Illuminate\Support\Str::plural('order', $orders->total()) }}</span></div>
        @if ($orders->isEmpty())
            <div class="px-6 py-14 text-center"><span class="mx-auto flex size-12 items-center justify-center rounded-full bg-[#f4f4f5] text-black/35"><flux:icon.shopping-bag class="size-6" /></span><h3 class="mt-4 font-semibold">You have not placed an order yet</h3><p class="mt-2 text-sm text-black/50">Your completed checkout orders will appear here.</p><a href="{{ route('home') }}" class="mt-5 inline-flex rounded bg-[#0B3D2E] px-5 py-2.5 text-sm font-bold text-white">Start shopping</a></div>
        @else
            <div class="divide-y divide-black/10">
                @foreach ($orders as $order)
                    <a href="{{ route('account.orders.show', $order->order_number) }}" class="grid gap-4 px-5 py-5 transition hover:bg-[#faf8f7] sm:grid-cols-[1.2fr_1fr_1fr_auto] sm:items-center">
                        <div><p class="text-sm text-black/45">Order number</p><p class="mt-1 font-semibold text-[#1B1B1B]">{{ $order->order_number }}</p></div>
                        <div><p class="text-sm text-black/45">Placed</p><p class="mt-1 text-sm font-medium">{{ $order->placed_at->format('d M Y') }}</p></div>
                        <div><p class="text-sm text-black/45">Status</p><p class="mt-1 text-sm font-semibold text-[#6A0D2B]">{{ $order->status->label() }}</p></div>
                        <div class="sm:text-right"><p class="font-bold">{{ $order->formattedTotal() }}</p><p class="mt-1 text-xs text-black/45">{{ $order->designer_orders_count }} {{ \Illuminate\Support\Str::plural('designer', $order->designer_orders_count) }}</p></div>
                    </a>
                @endforeach
            </div>
            @if ($orders->hasPages())<div class="border-t border-black/10 px-5 py-4">{{ $orders->links() }}</div>@endif
        @endif
    </section>
</x-layouts::account>
