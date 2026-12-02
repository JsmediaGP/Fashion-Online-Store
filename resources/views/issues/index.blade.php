<x-layouts::account title="Returns and problems">
    @php($usesMarketplace = app(\App\Services\AuthenticationRedirector::class)->usesMarketplace(auth()->user()))
    <div @class(['designer-page' => ! $usesMarketplace, 'space-y-5' => $usesMarketplace])>
        <header class="designer-page-header">
            <p class="designer-eyebrow">{{ $user->canReviewDesignerApplications() ? 'Marketplace operations' : 'After delivery' }}</p>
            <h1 class="designer-page-title">{{ $user->canReviewDesignerApplications() ? 'Disputes' : 'Returns and problems' }}</h1>
            <p class="designer-page-copy">{{ $user->canReviewDesignerApplications() ? 'Decide cases that customers and designers could not settle, and follow refunds.' : 'Follow every return, alteration and refund from report to resolution.' }}</p>
        </header>

        @if ($usesMarketplace)<div class="designer-panel overflow-hidden p-2">@include('partials.account-navigation')</div>@endif

        <nav data-scroll-fade aria-label="Filter cases" class="designer-panel flex gap-1 overflow-x-auto p-2 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
            <a href="{{ route('issues.index') }}" class="designer-filter-pill {{ $selectedStatus ? '' : 'designer-filter-pill-active' }}">All <span class="opacity-60">{{ $statusCounts->sum() }}</span></a>
            @foreach (\App\Enums\IssueStatus::cases() as $status)
                @if ($statusCounts->get($status->value, 0) > 0 || $selectedStatus === $status)
                    <a href="{{ route('issues.index', ['status' => $status->value]) }}" class="designer-filter-pill {{ $selectedStatus === $status ? 'designer-filter-pill-active' : '' }}">{{ $status->label() }} <span class="opacity-60">{{ $statusCounts->get($status->value, 0) }}</span></a>
                @endif
            @endforeach
        </nav>

        <section class="designer-panel overflow-hidden">
            <div class="divide-y divide-asonex-gold/15">
                @forelse ($issues as $issue)
                    <a href="{{ route('issues.show', $issue) }}" class="grid gap-3 p-5 transition hover:bg-asonex-ivory/60 sm:grid-cols-[1.4fr_1fr_auto] sm:items-center sm:p-6 dark:hover:bg-white/5">
                        <div class="min-w-0">
                            <h2 class="font-semibold text-asonex-charcoal dark:text-white">{{ $issue->reason->label() }}</h2>
                            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ $issue->reference }} · {{ $issue->item?->product_name ?? 'Whole order' }}</p>
                        </div>
                        <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ $user->role === \App\Enums\UserRole::Designer ? $issue->order->contact_name : $issue->designerOrder->designer_brand_name }}<br>{{ $issue->designerOrder->reference }}</p>
                        <div class="sm:text-right">
                            <span class="rounded-full bg-asonex-ivory px-2.5 py-1 text-xs font-bold text-asonex-wine dark:bg-white/10 dark:text-asonex-gold">{{ $issue->status->label() }}</span>
                            @if ($issue->due_at)<p class="mt-2 text-xs text-zinc-500 dark:text-zinc-400">Due {{ $issue->due_at->diffForHumans() }}</p>@endif
                        </div>
                    </a>
                @empty
                    <div class="px-6 py-16 text-center">
                        <span class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-asonex-ivory text-asonex-emerald dark:bg-white/10 dark:text-asonex-gold"><flux:icon.check-circle class="size-6" /></span>
                        <p class="designer-section-title mt-4 !text-xl">No cases here</p>
                        <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Reported problems will appear here.</p>
                    </div>
                @endforelse
            </div>
            @if ($issues->hasPages())<div class="border-t border-asonex-gold/15 p-5">{{ $issues->links() }}</div>@endif
        </section>
    </div>
</x-layouts::account>
