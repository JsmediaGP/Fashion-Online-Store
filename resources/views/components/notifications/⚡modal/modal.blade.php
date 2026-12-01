<div>
    <flux:modal name="notifications" class="!min-w-0 w-[calc(100%-2rem)] max-w-lg overflow-hidden !p-0" aria-labelledby="notifications-modal-title">
        <header class="flex flex-col gap-3 border-b border-asonex-gold/20 px-5 py-5 pe-14 sm:px-6">
            <div class="flex flex-wrap items-center gap-3">
                <h2 id="notifications-modal-title" class="designer-section-title !text-xl">Notifications</h2>
                @if ($this->unreadCount > 0)
                    <span class="rounded-full bg-asonex-wine px-2.5 py-1 text-xs font-extrabold text-white">{{ $this->unreadCount }} unread</span>
                @endif
            </div>
            @if ($this->unreadCount > 0)
                <button type="button" wire:click="markAllRead" wire:loading.attr="disabled" class="inline-flex min-h-11 w-fit items-center text-sm font-bold text-asonex-emerald hover:text-asonex-wine dark:text-asonex-gold dark:hover:text-white">Mark all as read</button>
            @endif
        </header>

        <div class="max-h-[60vh] overflow-y-auto" aria-live="polite">
            @if (! $loaded)
                <div class="space-y-4 p-5 sm:p-6" role="status">
                    <span class="sr-only">Loading notifications</span>
                    @foreach (range(1, 3) as $row)
                        <div wire:key="notification-placeholder-{{ $row }}" class="flex animate-pulse gap-4">
                            <span class="size-10 rounded-xl bg-asonex-ivory dark:bg-white/10"></span>
                            <span class="flex-1 space-y-2"><span class="block h-3 w-1/2 rounded bg-asonex-ivory dark:bg-white/10"></span><span class="block h-3 w-full rounded bg-asonex-ivory dark:bg-white/10"></span></span>
                        </div>
                    @endforeach
                </div>
            @elseif ($this->notifications->isEmpty())
                <div class="px-6 py-12 text-center">
                    <span class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-asonex-ivory text-asonex-emerald dark:bg-white/10 dark:text-asonex-gold"><flux:icon.bell class="size-6" /></span>
                    <p class="mt-4 font-semibold text-asonex-charcoal dark:text-white">You are all caught up</p>
                    <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">New updates will appear here.</p>
                </div>
            @else
                <ul class="divide-y divide-asonex-gold/15">
                    @foreach ($this->notifications as $notification)
                        <li wire:key="notification-{{ $notification->id }}">
                            <button type="button" wire:click="open('{{ $notification->id }}')" wire:loading.attr="disabled" @class(['group flex w-full items-start gap-4 px-5 py-4 text-left transition hover:bg-asonex-ivory/70 sm:px-6 dark:hover:bg-white/5', 'bg-asonex-ivory/45 dark:bg-asonex-gold/5' => ! $notification->read_at])>
                                <span @class(['mt-0.5 flex size-9 shrink-0 items-center justify-center rounded-xl', 'bg-asonex-emerald text-asonex-gold' => ! $notification->read_at, 'bg-zinc-100 text-zinc-500 dark:bg-white/10' => $notification->read_at])><flux:icon.bell class="size-4" /></span>
                                <span class="min-w-0 flex-1">
                                    <span class="block font-bold text-asonex-charcoal group-hover:text-asonex-emerald dark:text-white dark:group-hover:text-asonex-gold">{{ $notification->data['title'] ?? 'Update' }}</span>
                                    <span class="mt-1 block text-sm leading-6 text-zinc-600 dark:text-zinc-300">{{ $notification->data['message'] ?? '' }}</span>
                                    <span class="mt-1 block text-xs text-zinc-500 dark:text-zinc-400">{{ $notification->created_at->diffForHumans() }}@unless ($notification->read_at)<span class="ms-2 font-extrabold text-asonex-wine dark:text-asonex-gold">New</span>@endunless</span>
                                </span>
                            </button>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <footer class="border-t border-asonex-gold/20 p-4 sm:px-6">
            <a href="{{ route('account.notifications.index') }}" class="designer-button w-full">View all notifications</a>
        </footer>
    </flux:modal>
</div>
