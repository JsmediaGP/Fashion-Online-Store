<x-layouts::account title="My account">
    <div class="mb-5 rounded-md bg-white px-5 py-5 shadow-sm sm:px-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-[#1B1B1B]">My account</h1>
                <p class="mt-1 text-base text-black/55">Hello {{ \Illuminate\Support\Str::before($user->name, ' ') }}, manage your account and shopping activity here.</p>
            </div>
            <a href="{{ route('home') }}" class="inline-flex w-fit rounded bg-[#0B3D2E] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#082F24]">Continue shopping</a>
        </div>
    </div>

    <div class="mb-5 overflow-hidden rounded-md bg-white shadow-sm">
        <div class="px-3 sm:px-5">@include('partials.account-navigation')</div>
    </div>

    <div class="grid gap-5 md:grid-cols-2">
        <section class="rounded-md bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-black/10 px-5 py-4">
                <h2 class="text-base font-semibold uppercase text-[#1B1B1B]">Personal information</h2>
                <a href="{{ route('profile.edit') }}" class="text-sm font-bold text-[#0B3D2E] hover:text-[#06271D]">Edit</a>
            </div>
            <div class="px-5 py-5">
                <div class="flex items-center gap-4">
                    <span class="flex size-12 shrink-0 items-center justify-center rounded-full bg-[#f3e7eb] text-base font-bold text-[#0B3D2E]">{{ $user->initials() }}</span>
                    <div class="min-w-0"><p class="truncate font-semibold text-[#1B1B1B]">{{ $user->name }}</p><p class="mt-1 truncate text-sm text-black/50">Customer since {{ $user->created_at->format('F Y') }}</p></div>
                </div>

                <dl class="mt-5 divide-y divide-black/10 border-t border-black/10">
                    <div class="grid grid-cols-[7rem_1fr] gap-3 py-3 text-sm"><dt class="text-black/50">Email</dt><dd class="truncate font-medium text-[#1B1B1B]">{{ $user->email }}</dd></div>
                    <div class="grid grid-cols-[7rem_1fr] gap-3 py-3 text-sm"><dt class="text-black/50">Phone</dt><dd class="font-medium text-[#1B1B1B]">{{ $user->phone ?: 'Not provided' }}</dd></div>
                    <div class="grid grid-cols-[7rem_1fr] gap-3 py-3 text-sm"><dt class="text-black/50">Status</dt><dd class="inline-flex items-center gap-2 font-medium text-[#487451]"><flux:icon.check-circle class="size-4" /> Verified account</dd></div>
                </dl>
            </div>
        </section>

        <section class="rounded-md bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-black/10 px-5 py-4">
                <h2 class="text-base font-semibold uppercase text-[#1B1B1B]">Login & security</h2>
                <a href="{{ route('security.edit') }}" class="text-sm font-bold text-[#0B3D2E] hover:text-[#06271D]">Manage</a>
            </div>
            <div class="px-5 py-5">
                <div class="flex items-start gap-3">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-[#f4f4f5] text-black/55"><flux:icon.lock-closed class="size-5" /></span>
                    <div><p class="font-semibold text-[#1B1B1B]">Password</p><p class="mt-1 text-sm leading-5 text-black/50">Use a strong, unique password to protect your account.</p></div>
                </div>
                <div class="mt-5 flex items-start gap-3 border-t border-black/10 pt-5">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-[#f4f4f5] text-black/55"><flux:icon.shield-check class="size-5" /></span>
                    <div><p class="font-semibold text-[#1B1B1B]">Two-factor authentication</p><p class="mt-1 text-sm leading-5 text-black/50">Add an extra verification step when signing in.</p></div>
                </div>
                <a href="{{ route('security.edit') }}" class="mt-6 inline-flex rounded border border-[#0B3D2E] px-4 py-2.5 text-sm font-bold text-[#0B3D2E] transition hover:bg-[#f9eff2]">Review security settings</a>
            </div>
        </section>
    </div>

    <section class="mt-5 rounded-md bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-black/10 px-5 py-4 sm:px-6">
            <h2 class="text-base font-semibold uppercase text-[#1B1B1B]">Recent orders</h2>
            <a href="{{ route('account.orders.index') }}" class="text-sm font-bold text-[#0B3D2E]">View all ({{ $ordersCount }})</a>
        </div>
        @if ($recentOrders->isEmpty())
            <div class="flex flex-col items-center px-6 py-12 text-center">
                <span class="flex size-12 items-center justify-center rounded-full bg-[#f4f4f5] text-black/35"><flux:icon.shopping-bag class="size-6" /></span>
                <h3 class="mt-4 text-base font-semibold text-[#1B1B1B]">You have not placed an order yet</h3>
                <p class="mt-2 max-w-md text-sm leading-6 text-black/50">Your orders, delivery progress and purchase details will be shown here.</p>
                <a href="{{ route('home') }}" class="mt-5 inline-flex rounded bg-[#0B3D2E] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#082F24]">Start shopping</a>
            </div>
        @else
            <div class="divide-y divide-black/10">
                @foreach ($recentOrders as $order)
                    <a href="{{ route('account.orders.show', $order->order_number) }}" class="grid gap-3 px-5 py-4 transition hover:bg-[#faf8f7] sm:grid-cols-[1.2fr_1fr_1fr_auto] sm:items-center"><div><p class="text-xs text-black/45">Order</p><p class="mt-1 text-sm font-semibold">{{ $order->order_number }}</p></div><div><p class="text-xs text-black/45">Placed</p><p class="mt-1 text-sm">{{ $order->placed_at->format('d M Y') }}</p></div><div><p class="text-xs text-black/45">Status</p><p class="mt-1 text-sm font-semibold text-[#6A0D2B]">{{ $order->status->label() }}</p></div><p class="font-bold sm:text-right">{{ $order->formattedTotal() }}</p></a>
                @endforeach
            </div>
        @endif
    </section>

    <section class="mt-5 flex flex-col gap-4 rounded-md bg-white px-5 py-5 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:px-6">
        <div class="flex items-center gap-4">
            <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-[#f3e7eb] text-[#0B3D2E]"><flux:icon.shopping-cart class="size-5" /></span>
            <div><h2 class="font-semibold text-[#1B1B1B]">Shopping cart</h2><p class="mt-1 text-sm text-black/50">You currently have {{ $cartQuantity }} {{ \Illuminate\Support\Str::plural('item', $cartQuantity) }} in your cart.</p></div>
        </div>
        <a href="{{ route('cart.index') }}" class="inline-flex w-fit rounded border border-black/15 px-4 py-2.5 text-sm font-bold text-[#1B1B1B] transition hover:border-[#0B3D2E] hover:text-[#0B3D2E]">View cart</a>
    </section>
</x-layouts::account>
