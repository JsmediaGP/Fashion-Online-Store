<x-layouts::account title="Notifications">
    @if (session('status'))<div class="mb-5 rounded border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-700">{{ session('status') }}</div>@endif

    @if (auth()->user()->role === \App\Enums\UserRole::Customer)
        <div class="mb-5 overflow-hidden rounded-md bg-white shadow-sm"><div class="px-3 sm:px-5">@include('partials.account-navigation')</div></div>
    @endif

    <section class="overflow-hidden rounded-md bg-white shadow-sm dark:bg-zinc-900">
        <header class="flex items-center justify-between gap-4 border-b border-black/10 px-5 py-5 dark:border-white/10 sm:px-6">
            <div><p class="text-xs font-bold uppercase tracking-[0.14em] text-[#6A0D2B]">Updates</p><h1 class="mt-1 text-2xl font-semibold text-[#1B1B1B] dark:text-white">Notifications</h1></div>
            @if ($unreadCount > 0)
                <form method="POST" action="{{ route('account.notifications.read') }}">@csrf<button type="submit" class="rounded border border-[#0B3D2E]/25 px-3 py-2 text-sm font-semibold text-[#0B3D2E] dark:text-[#f2c8d5]">Mark all read</button></form>
            @endif
        </header>

        @if ($notifications->isEmpty())
            <div class="px-6 py-16 text-center"><span class="mx-auto flex size-12 items-center justify-center rounded-full bg-[#f4f4f5] text-black/35"><flux:icon.bell class="size-6" /></span><h2 class="mt-4 font-semibold dark:text-white">No notifications yet</h2><p class="mt-2 text-sm text-black/50 dark:text-white/50">Delivery and order updates will appear here.</p></div>
        @else
            <div class="divide-y divide-black/10 dark:divide-white/10">
                @foreach ($notifications as $notification)
                    <form method="POST" action="{{ route('account.notifications.open', $notification->id) }}">@csrf<button type="submit" class="block w-full px-5 py-5 text-left transition hover:bg-[#faf8f7] dark:hover:bg-zinc-800 sm:px-6 {{ $notification->read_at ? '' : 'bg-[#fcf6f8] dark:bg-[#0B3D2E]/10' }}"><span class="flex items-start gap-4"><span class="mt-1 size-2 shrink-0 rounded-full {{ $notification->read_at ? 'bg-black/15 dark:bg-white/20' : 'bg-[#0B3D2E]' }}"></span><span class="min-w-0 flex-1"><span class="flex items-start justify-between gap-4"><span class="font-semibold text-[#1B1B1B] dark:text-white">{{ $notification->data['title'] ?? 'Order update' }}</span><time class="shrink-0 text-xs text-black/40 dark:text-white/40">{{ $notification->created_at->diffForHumans() }}</time></span><span class="mt-1 block text-sm leading-6 text-black/55 dark:text-white/55">{{ $notification->data['message'] ?? '' }}</span></span></span></button></form>
                @endforeach
            </div>
            @if ($notifications->hasPages())<div class="border-t border-black/10 px-5 py-4 dark:border-white/10">{{ $notifications->links() }}</div>@endif
        @endif
    </section>
</x-layouts::account>
