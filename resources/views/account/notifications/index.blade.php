<x-layouts::account title="Notifications">
    @php($isDesigner = auth()->user()->role === \App\Enums\UserRole::Designer)

    <div @class(['designer-page' => $isDesigner, 'space-y-5' => ! $isDesigner])>
        @if (session('status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>
        @endif

        @if ($isDesigner)
            <header class="designer-page-header">
                <div class="flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <p class="designer-eyebrow">Studio inbox</p>
                        <h1 class="designer-page-title">Notifications</h1>
                        <p class="designer-page-copy">Keep up with new orders, customer decisions, fittings, cancellations and delivery activity.</p>
                    </div>
                    @if ($unreadCount > 0)
                        <form method="POST" action="{{ route('account.notifications.read') }}">
                            @csrf
                            <button type="submit" class="designer-action-primary"><flux:icon.check-circle class="size-4" /> Mark all read</button>
                        </form>
                    @endif
                </div>
            </header>
        @else
            <div class="overflow-hidden rounded-md bg-white shadow-sm">
                <div class="px-3 sm:px-5">@include('partials.account-navigation')</div>
            </div>
        @endif

        <section @class(['designer-panel overflow-hidden' => $isDesigner, 'overflow-hidden rounded-md bg-white shadow-sm dark:bg-zinc-900' => ! $isDesigner])>
            <header class="flex flex-col gap-4 border-b border-asonex-gold/15 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <div>
                    <p class="text-xs font-extrabold uppercase tracking-[0.16em] text-asonex-wine">Updates</p>
                    <div class="mt-1 flex flex-wrap items-center gap-3">
                        <h2 class="font-display text-2xl font-semibold text-asonex-charcoal dark:text-white">{{ $isDesigner ? 'Recent activity' : 'Notifications' }}</h2>
                        @if ($unreadCount > 0)
                            <span class="rounded-full bg-asonex-wine px-2.5 py-1 text-xs font-extrabold text-white">{{ $unreadCount }} unread</span>
                        @endif
                    </div>
                </div>
                @if (! $isDesigner && $unreadCount > 0)
                    <form method="POST" action="{{ route('account.notifications.read') }}">
                        @csrf
                        <button type="submit" class="rounded-xl border border-asonex-emerald/25 px-3 py-2 text-sm font-bold text-asonex-emerald">Mark all read</button>
                    </form>
                @endif
            </header>

            @if ($notifications->isEmpty())
                <div class="px-6 py-16 text-center sm:py-20">
                    <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-asonex-ivory text-asonex-emerald"><flux:icon.bell class="size-7" /></span>
                    <h2 class="mt-5 font-display text-xl font-semibold text-asonex-charcoal dark:text-white">You are all caught up</h2>
                    <p class="mx-auto mt-2 max-w-sm text-sm leading-6 text-zinc-500">Order, delivery and account updates will appear here as they happen.</p>
                </div>
            @else
                <div class="divide-y divide-asonex-gold/15">
                    @foreach ($notifications as $notification)
                        <form method="POST" action="{{ route('account.notifications.open', $notification->id) }}">
                            @csrf
                            <button type="submit" class="group block w-full px-5 py-5 text-left transition hover:bg-asonex-ivory/60 dark:hover:bg-white/5 sm:px-6 {{ $notification->read_at ? '' : 'bg-asonex-ivory/45 dark:bg-asonex-gold/5' }}">
                                <span class="flex items-start gap-4">
                                    <span class="mt-0.5 flex size-10 shrink-0 items-center justify-center rounded-xl {{ $notification->read_at ? 'bg-zinc-100 text-zinc-400 dark:bg-white/10' : 'bg-asonex-emerald text-asonex-gold' }}">
                                        <flux:icon.bell class="size-5" />
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="flex flex-col gap-1 sm:flex-row sm:items-start sm:justify-between sm:gap-4">
                                            <span class="font-bold text-asonex-charcoal transition group-hover:text-asonex-emerald dark:text-white">{{ $notification->data['title'] ?? 'Order update' }}</span>
                                            <time class="shrink-0 text-xs font-semibold text-zinc-400">{{ $notification->created_at->diffForHumans() }}</time>
                                        </span>
                                        <span class="mt-1.5 block text-sm leading-6 text-zinc-600 dark:text-zinc-300">{{ $notification->data['message'] ?? '' }}</span>
                                        @if (! $notification->read_at)
                                            <span class="mt-2 inline-flex items-center gap-1.5 text-xs font-extrabold text-asonex-wine"><span class="size-1.5 rounded-full bg-current"></span>New update</span>
                                        @endif
                                    </span>
                                </span>
                            </button>
                        </form>
                    @endforeach
                </div>

                @if ($notifications->hasPages())
                    <div class="border-t border-asonex-gold/15 px-5 py-4 sm:px-6">{{ $notifications->links() }}</div>
                @endif
            @endif
        </section>
    </div>
</x-layouts::account>
