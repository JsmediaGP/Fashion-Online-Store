<x-layouts::account title="My account">
    <header class="designer-page-header mb-5">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            <div>
            <p class="designer-eyebrow">Your Asonex account</p>
            <h1 class="designer-page-title">My account</h1>
            <p class="designer-page-copy">Hello {{ \Illuminate\Support\Str::before($user->name, ' ') }}, manage your account and shopping activity here.</p>
            </div>
            <a href="{{ route('home') }}" class="designer-action-primary">Continue shopping</a>
        </div>
    </header>
    <div class="designer-panel mb-5 overflow-hidden p-2">@include('partials.account-navigation')</div>

    <div class="grid gap-5 md:grid-cols-2">
        <section class="designer-panel">
            <div class="flex items-center justify-between border-b border-asonex-gold/20 px-5 py-4">
                <h2 class="designer-section-title !text-lg">Personal information</h2>
                <a href="{{ route('profile.edit') }}" class="inline-flex min-h-11 items-center text-sm font-bold text-asonex-emerald hover:text-asonex-wine">Edit</a>
            </div>
            <div class="px-5 py-5">
                <div class="flex items-center gap-4">
                    <span class="flex size-12 shrink-0 items-center justify-center rounded-full bg-asonex-ivory text-base font-bold text-asonex-emerald">{{ $user->initials() }}</span>
                    <div class="min-w-0"><p class="truncate font-semibold text-asonex-charcoal">{{ $user->name }}</p><p class="mt-1 text-sm text-black/60">Customer since {{ $user->created_at->format('F Y') }}</p></div>
                </div>

                <dl class="mt-5 divide-y divide-asonex-gold/15 border-t border-asonex-gold/20">
                    <div class="grid grid-cols-[4.5rem_minmax(0,1fr)] gap-3 sm:grid-cols-[7rem_minmax(0,1fr)] py-3 text-sm"><dt class="text-black/60">Email</dt><dd class="break-words font-medium text-asonex-charcoal">{{ $user->email }}</dd></div>
                    <div class="grid grid-cols-[4.5rem_minmax(0,1fr)] gap-3 sm:grid-cols-[7rem_minmax(0,1fr)] py-3 text-sm"><dt class="text-black/60">Phone</dt><dd class="font-medium text-asonex-charcoal">{{ $user->phone ?: 'Not provided' }}</dd></div>
                    <div class="grid grid-cols-[4.5rem_minmax(0,1fr)] gap-3 sm:grid-cols-[7rem_minmax(0,1fr)] py-3 text-sm"><dt class="text-black/60">Status</dt><dd class="inline-flex items-center gap-2 font-medium text-emerald-700"><flux:icon.check-circle class="size-4" /> Verified account</dd></div>
                </dl>
            </div>
        </section>

        <section class="designer-panel">
            <div class="flex items-center justify-between border-b border-asonex-gold/20 px-5 py-4">
                <h2 class="designer-section-title !text-lg">Login & security</h2>
                <a href="{{ route('security.edit') }}" class="inline-flex min-h-11 items-center text-sm font-bold text-asonex-emerald hover:text-asonex-wine">Manage</a>
            </div>
            <div class="px-5 py-5">
                <div class="flex items-start gap-3">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-asonex-ivory text-black/60"><flux:icon.lock-closed class="size-5" /></span>
                    <div><p class="font-semibold text-asonex-charcoal">Password</p><p class="mt-1 text-sm leading-5 text-black/60">Use a strong, unique password to protect your account.</p></div>
                </div>
                <div class="mt-5 flex items-start gap-3 border-t border-asonex-gold/20 pt-5">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-asonex-ivory text-black/60"><flux:icon.shield-check class="size-5" /></span>
                    <div><p class="font-semibold text-asonex-charcoal">Two-factor authentication</p><p class="mt-1 text-sm leading-5 text-black/60">Add an extra verification step when signing in.</p></div>
                </div>
                <a href="{{ route('security.edit') }}" class="mt-6 designer-button-outline">Review security settings</a>
            </div>
        </section>
    </div>

    <section class="mt-5 designer-panel">
        <div class="flex items-center justify-between border-b border-asonex-gold/20 px-5 py-4 sm:px-6">
            <h2 class="designer-section-title !text-lg">Recent orders</h2>
            <a href="{{ route('account.orders.index') }}" class="inline-flex min-h-11 items-center text-sm font-bold text-asonex-emerald">View all ({{ $ordersCount }})</a>
        </div>
        @if ($recentOrders->isEmpty())
            <div class="flex flex-col items-center px-6 py-12 text-center">
                <span class="flex size-12 items-center justify-center rounded-full bg-asonex-ivory text-black/60"><flux:icon.shopping-bag class="size-6" /></span>
                <h3 class="mt-4 text-base font-semibold text-asonex-charcoal">You have not placed an order yet</h3>
                <p class="mt-2 max-w-md text-sm leading-6 text-black/60">Your orders, delivery progress and purchase details will be shown here.</p>
                <a href="{{ route('home') }}" class="mt-5 designer-button">Start shopping</a>
            </div>
        @else
            <div class="divide-y divide-asonex-gold/15">
                @foreach ($recentOrders as $order)
                    <a href="{{ route('account.orders.show', $order->order_number) }}" class="grid gap-3 px-5 py-4 transition hover:bg-asonex-ivory sm:grid-cols-[1.2fr_1fr_1fr_auto] sm:items-center"><div><p class="text-xs text-black/60">Order</p><p class="mt-1 text-sm font-semibold">{{ $order->order_number }}</p></div><div><p class="text-xs text-black/60">Placed</p><p class="mt-1 text-sm">{{ $order->placed_at->format('d M Y') }}</p></div><div><p class="text-xs text-black/60">Status</p><p class="mt-1 text-sm font-semibold text-asonex-wine">{{ $order->status->label() }}</p></div><p class="font-bold sm:text-right">{{ $order->formattedTotal() }}</p></a>
                @endforeach
            </div>
        @endif
    </section>

    <section class="mt-5 flex flex-col gap-4 designer-panel px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
        <div class="flex items-center gap-4">
            <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-asonex-ivory text-asonex-emerald"><flux:icon.shopping-cart class="size-5" /></span>
            <div><h2 class="designer-section-title !text-lg">Shopping cart</h2><p class="mt-1 text-sm text-black/60">You currently have {{ $cartQuantity }} {{ \Illuminate\Support\Str::plural('item', $cartQuantity) }} in your cart.</p></div>
        </div>
        <a href="{{ route('cart.index') }}" class="designer-button-outline w-fit">View cart</a>
    </section>
</x-layouts::account>
