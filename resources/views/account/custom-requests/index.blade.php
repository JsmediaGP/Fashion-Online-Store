<x-layouts::account title="Custom requests">
    <header class="mb-5 rounded-2xl bg-white px-5 py-6 shadow-sm sm:px-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[.18em] text-asonex-wine">Made for you</p>
                <h1 class="mt-2 font-display text-3xl font-semibold">Custom requests</h1>
                <p class="mt-1 text-sm text-black/50">Quotes, conversations and production progress in one place.</p>
            </div>
            @if($unreadMessagesCount > 0)
                <span class="inline-flex w-fit items-center gap-2 rounded-full bg-asonex-wine/10 px-3 py-2 text-xs font-extrabold text-asonex-wine">
                    <span class="size-2 rounded-full bg-asonex-wine"></span>
                    {{ $unreadMessagesCount }} unread {{ str('message')->plural($unreadMessagesCount) }}
                </span>
            @endif
        </div>
    </header>

    <section class="overflow-hidden rounded-2xl bg-white shadow-sm">
        @forelse($customRequests as $customRequest)
            <a href="{{ route('account.custom-requests.show', $customRequest) }}" class="grid gap-4 border-b border-black/10 px-5 py-5 transition last:border-0 hover:bg-asonex-ivory sm:grid-cols-[minmax(0,1.2fr)_minmax(8rem,.7fr)_auto] sm:items-center">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <p class="truncate font-semibold">{{ $customRequest->outfit_type }}</p>
                        @if($customRequest->unread_messages_count > 0)
                            <span class="inline-flex shrink-0 rounded-full bg-asonex-wine px-2 py-0.5 text-[10px] font-extrabold text-white">{{ $customRequest->unread_messages_count }} new</span>
                        @endif
                    </div>
                    <p class="mt-1 truncate text-sm text-black/45">{{ $customRequest->reference }} · {{ $customRequest->designerProfile->brand_name }}</p>
                </div>
                <div>
                    <p class="text-xs uppercase tracking-wider text-black/40">Status</p>
                    <p class="mt-1 text-sm font-bold text-asonex-wine">{{ $customRequest->status->label() }}</p>
                </div>
                <div class="sm:text-right">
                    <p class="font-semibold">{{ $customRequest->acceptedQuote?->formattedSubtotal() ?? $customRequest->formattedBudget() ?? 'Quote pending' }}</p>
                    <p class="mt-1 text-xs text-black/40">{{ $customRequest->created_at->format('d M Y') }}</p>
                </div>
            </a>
        @empty
            <div class="px-6 py-16 text-center">
                <flux:icon.scissors class="mx-auto size-10 text-black/25"/>
                <h2 class="mt-4 font-semibold">No custom requests yet</h2>
                <p class="mt-2 text-sm text-black/50">Open a designer profile to start one.</p>
                <a href="{{ route('home') }}" class="mt-5 inline-flex rounded-xl bg-asonex-emerald px-5 py-3 text-sm font-bold text-white">Explore designers</a>
            </div>
        @endforelse

        @if($customRequests->hasPages())
            <div class="border-t border-black/10 px-5 py-4">{{ $customRequests->links() }}</div>
        @endif
    </section>
</x-layouts::account>
