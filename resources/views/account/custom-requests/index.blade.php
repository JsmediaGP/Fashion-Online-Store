<x-layouts::account title="Custom requests">
    <header class="designer-page-header mb-5">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            <div>
            <p class="designer-eyebrow">Made for you</p>
            <h1 class="designer-page-title">Custom requests</h1>
            <p class="designer-page-copy">Quotes, conversations and production progress in one place.</p>
            </div>
            @if($unreadMessagesCount > 0)
                <span class="inline-flex w-fit shrink-0 items-center gap-2 rounded-full bg-white/10 px-3 py-2 text-xs font-extrabold text-white">
                    <span class="size-2 rounded-full bg-asonex-gold"></span>
                    {{ $unreadMessagesCount }} unread {{ str('message')->plural($unreadMessagesCount) }}
                </span>
            @endif
        </div>
    </header>
    <div class="designer-panel mb-5 overflow-hidden p-2">@include('partials.account-navigation')</div>

    <section class="overflow-hidden designer-panel">
        @if($customRequests->isNotEmpty())
            <div class="hidden grid-cols-[minmax(0,1fr)_11rem_12rem] gap-6 border-b border-asonex-gold/20 bg-asonex-ivory/60 px-5 py-3 text-xs font-bold uppercase tracking-wider text-black/60 md:grid" aria-hidden="true">
                <span>Request</span>
                <span>Status</span>
                <span class="text-right">Price</span>
            </div>
        @endif
        @forelse($customRequests as $customRequest)
            <a href="{{ route('account.custom-requests.show', $customRequest) }}" class="grid gap-3 border-b border-asonex-gold/20 px-5 py-4 transition last:border-0 hover:bg-asonex-ivory md:grid-cols-[minmax(0,1fr)_11rem_12rem] md:items-center md:gap-6">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <p class="min-w-0 max-w-full break-words font-semibold">{{ $customRequest->outfit_type }}</p>
                        @if($customRequest->unread_messages_count > 0)
                            <span class="inline-flex shrink-0 rounded-full bg-asonex-wine px-2 py-0.5 text-[0.7rem] font-extrabold text-white">{{ $customRequest->unread_messages_count }} new</span>
                        @endif
                    </div>
                    <p class="mt-1 break-words text-sm text-black/60">{{ $customRequest->reference }} · {{ $customRequest->designerProfile->brand_name }}</p>
                </div>
                <div class="flex items-center justify-between gap-4 md:contents">
                    <div>
                        <span class="sr-only">Status:</span>
                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-bold ring-1 ring-inset {{ $customRequest->status->badgeClasses() }}">{{ $customRequest->status->label() }}</span>
                    </div>
                    <div class="shrink-0 text-right">
                        <p class="font-semibold tabular-nums">{{ $customRequest->acceptedQuote?->formattedSubtotal() ?? $customRequest->formattedBudget() ?? 'Quote pending' }}</p>
                        <p class="mt-1 text-xs text-black/60">{{ $customRequest->created_at->format('d M Y') }}</p>
                    </div>
                </div>
            </a>
        @empty
            <div class="px-6 py-16 text-center">
                <flux:icon.scissors class="mx-auto size-10 text-black/25"/>
                <h2 class="mt-4 font-semibold">No custom requests yet</h2>
                <p class="mt-2 text-sm text-black/60">Open a designer profile to start one.</p>
                <a href="{{ route('home') }}" class="mt-5 designer-button">Explore designers</a>
            </div>
        @endforelse

        @if($customRequests->hasPages())
            <div class="border-t border-asonex-gold/20 px-5 py-4">{{ $customRequests->links() }}</div>
        @endif
    </section>
</x-layouts::account>
