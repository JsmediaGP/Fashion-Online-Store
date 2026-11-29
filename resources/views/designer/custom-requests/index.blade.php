<x-layouts::app title="Custom requests">
    <div class="mx-auto w-full max-w-7xl space-y-6 px-4 py-6 sm:px-6 sm:py-8">
        <header class="overflow-hidden rounded-[2rem] bg-asonex-emerald text-white shadow-sm">
            <div class="relative px-5 py-7 sm:px-8 sm:py-9">
                <div aria-hidden="true" class="absolute -right-16 -top-24 size-64 rounded-full border-[42px] border-white/5"></div>
                <div aria-hidden="true" class="absolute -bottom-28 right-24 size-56 rounded-full bg-asonex-gold/10 blur-3xl"></div>

                <div class="relative max-w-2xl">
                    <p class="text-xs font-extrabold uppercase tracking-[.2em] text-asonex-gold">Made-to-order studio</p>
                    <h1 class="mt-3 font-display text-3xl font-semibold tracking-tight sm:text-4xl">Custom request workspace</h1>
                    <p class="mt-3 max-w-xl text-sm leading-6 text-white/70 sm:text-base">Move every brief from first review to final fitting, without losing sight of the customer or deadline.</p>
                    @if($unreadMessagesCount > 0)
                        <span class="mt-4 inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-2 text-xs font-extrabold text-white">
                            <span class="size-2 rounded-full bg-asonex-gold"></span>
                            {{ $unreadMessagesCount }} unread {{ str('message')->plural($unreadMessagesCount) }}
                        </span>
                    @endif
                </div>

                <dl class="relative mt-7 grid grid-cols-2 gap-3 lg:grid-cols-4">
                    <a href="{{ route('designer.custom-requests.index', ['queue' => 'new']) }}" class="rounded-2xl border border-white/10 bg-white/10 p-4 transition hover:bg-white/15">
                        <dt class="text-xs font-bold uppercase tracking-wide text-white/60">New requests</dt>
                        <dd class="mt-2 text-3xl font-extrabold">{{ $summaryCounts['new'] }}</dd>
                        <span class="mt-2 block text-xs text-white/60">Waiting for review</span>
                    </a>
                    <a href="{{ route('designer.custom-requests.index', ['queue' => 'quote_work']) }}" class="rounded-2xl border border-white/10 bg-white/10 p-4 transition hover:bg-white/15">
                        <dt class="text-xs font-bold uppercase tracking-wide text-white/60">Quote work</dt>
                        <dd class="mt-2 text-3xl font-extrabold">{{ $summaryCounts['quote_work'] }}</dd>
                        <span class="mt-2 block text-xs text-white/60">Prepare or revise</span>
                    </a>
                    <a href="{{ route('designer.custom-requests.index', ['queue' => 'awaiting_customer']) }}" class="rounded-2xl border border-white/10 bg-white/10 p-4 transition hover:bg-white/15">
                        <dt class="text-xs font-bold uppercase tracking-wide text-white/60">With customer</dt>
                        <dd class="mt-2 text-3xl font-extrabold">{{ $summaryCounts['awaiting_customer'] }}</dd>
                        <span class="mt-2 block text-xs text-white/60">Quote or payment response</span>
                    </a>
                    <a href="{{ route('designer.custom-requests.index', ['queue' => 'active_work']) }}" class="rounded-2xl border border-white/10 bg-white/10 p-4 transition hover:bg-white/15">
                        <dt class="text-xs font-bold uppercase tracking-wide text-white/60">Active work</dt>
                        <dd class="mt-2 text-3xl font-extrabold">{{ $summaryCounts['active_work'] }}</dd>
                        <span class="mt-2 block text-xs text-white/60">Production and fittings</span>
                    </a>
                </dl>
            </div>
        </header>

        <section class="overflow-hidden rounded-[1.75rem] border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <div class="border-b border-zinc-200 px-4 pt-4 dark:border-zinc-700 sm:px-6 sm:pt-5">
                <div class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-4 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                    @foreach($queues as $key => $queue)
                        <a
                            href="{{ route('designer.custom-requests.index', array_merge(request()->except(['queue', 'page']), ['queue' => $key])) }}"
                            @class([
                                'inline-flex shrink-0 items-center gap-2 rounded-full px-4 py-2 text-sm font-bold transition',
                                'bg-asonex-emerald text-white shadow-sm' => $activeQueue === $key,
                                'bg-zinc-100 text-zinc-600 hover:bg-zinc-200 dark:bg-zinc-800 dark:text-zinc-300 dark:hover:bg-zinc-700' => $activeQueue !== $key,
                            ])
                            @if($activeQueue === $key) aria-current="page" @endif
                        >
                            {{ $queue['label'] }}
                            <span @class([
                                'rounded-full px-2 py-0.5 text-[11px]',
                                'bg-white/15 text-white' => $activeQueue === $key,
                                'bg-white text-zinc-500 dark:bg-zinc-900 dark:text-zinc-400' => $activeQueue !== $key,
                            ])>{{ $queue['count'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>

            <form method="GET" action="{{ route('designer.custom-requests.index') }}" class="grid gap-3 border-b border-zinc-200 bg-zinc-50/70 p-4 dark:border-zinc-700 dark:bg-zinc-950/30 sm:p-6 lg:grid-cols-[minmax(15rem,1fr)_13rem_12rem_auto] lg:items-end">
                <input type="hidden" name="queue" value="{{ $activeQueue }}">

                <label class="block">
                    <span class="mb-2 block text-xs font-extrabold uppercase tracking-wide text-zinc-500">Find a request</span>
                    <span class="relative block">
                        <svg class="pointer-events-none absolute left-3.5 top-1/2 size-5 -translate-y-1/2 text-zinc-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-3.8-3.8"></path></svg>
                        <input name="q" value="{{ $filters['q'] }}" maxlength="80" placeholder="Reference, outfit or customer" class="h-12 w-full rounded-xl border-zinc-200 bg-white pl-11 pr-4 text-sm placeholder:text-zinc-400 focus:border-asonex-emerald focus:ring-asonex-emerald dark:border-zinc-700 dark:bg-zinc-900">
                    </span>
                </label>

                <label class="block">
                    <span class="mb-2 block text-xs font-extrabold uppercase tracking-wide text-zinc-500">Fulfilment</span>
                    <span class="relative block">
                        <select name="fulfilment" class="h-12 w-full appearance-none rounded-xl border-zinc-200 bg-white py-0 pl-3.5 pr-10 text-sm focus:border-asonex-emerald focus:ring-asonex-emerald dark:border-zinc-700 dark:bg-zinc-900">
                            <option value="">All methods</option>
                            @foreach($fulfilmentMethods as $method)
                                <option value="{{ $method->value }}" @selected($filters['fulfilment'] === $method->value)>{{ $method->label() }}</option>
                            @endforeach
                        </select>
                        <svg class="pointer-events-none absolute right-3.5 top-1/2 size-4 -translate-y-1/2 text-zinc-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.22 7.22a.75.75 0 0 1 1.06 0L10 10.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 8.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" /></svg>
                    </span>
                </label>

                <label class="block">
                    <span class="mb-2 block text-xs font-extrabold uppercase tracking-wide text-zinc-500">Sort by</span>
                    <span class="relative block">
                        <select name="sort" class="h-12 w-full appearance-none rounded-xl border-zinc-200 bg-white py-0 pl-3.5 pr-10 text-sm focus:border-asonex-emerald focus:ring-asonex-emerald dark:border-zinc-700 dark:bg-zinc-900">
                            <option value="newest" @selected($filters['sort'] === 'newest')>Newest first</option>
                            <option value="oldest" @selected($filters['sort'] === 'oldest')>Oldest first</option>
                            <option value="needed_soon" @selected($filters['sort'] === 'needed_soon')>Needed soonest</option>
                        </select>
                        <svg class="pointer-events-none absolute right-3.5 top-1/2 size-4 -translate-y-1/2 text-zinc-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.22 7.22a.75.75 0 0 1 1.06 0L10 10.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 8.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" /></svg>
                    </span>
                </label>

                <div class="flex gap-2">
                    <button class="inline-flex h-12 flex-1 items-center justify-center rounded-xl bg-asonex-charcoal px-5 text-sm font-extrabold text-white transition hover:bg-black lg:flex-none">Apply</button>
                    @if($filters['q'] !== '' || $filters['fulfilment'] !== null || $filters['sort'] !== 'newest')
                        <a href="{{ route('designer.custom-requests.index', ['queue' => $activeQueue]) }}" class="inline-flex h-12 items-center justify-center rounded-xl border border-zinc-200 px-4 text-sm font-bold text-zinc-600 hover:bg-white dark:border-zinc-700 dark:text-zinc-300">Clear</a>
                    @endif
                </div>
            </form>

            <div class="flex flex-col gap-1 border-b border-zinc-200 px-4 py-4 dark:border-zinc-700 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <div>
                    <h2 class="font-display text-xl font-semibold text-zinc-950 dark:text-white">{{ $queues[$activeQueue]['label'] }}</h2>
                    <p class="mt-0.5 text-sm text-zinc-500">{{ number_format($customRequests->total()) }} {{ str('request')->plural($customRequests->total()) }} found</p>
                </div>
                @if($customRequests->total() > 0)
                    <p class="text-xs font-semibold text-zinc-400">Showing {{ $customRequests->firstItem() }}–{{ $customRequests->lastItem() }}</p>
                @endif
            </div>

            <div class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse($customRequests as $customRequest)
                    @php
                        $badgeClasses = match ($customRequest->status) {
                            \App\Enums\CustomRequestStatus::Submitted => 'bg-blue-50 text-blue-700 ring-blue-600/15 dark:bg-blue-500/10 dark:text-blue-300',
                            \App\Enums\CustomRequestStatus::Reviewing,
                            \App\Enums\CustomRequestStatus::ChangesRequested => 'bg-amber-50 text-amber-800 ring-amber-600/20 dark:bg-amber-500/10 dark:text-amber-300',
                            \App\Enums\CustomRequestStatus::QuoteSent,
                            \App\Enums\CustomRequestStatus::AwaitingDeliveryQuote,
                            \App\Enums\CustomRequestStatus::AwaitingPayment => 'bg-violet-50 text-violet-700 ring-violet-600/15 dark:bg-violet-500/10 dark:text-violet-300',
                            \App\Enums\CustomRequestStatus::Confirmed,
                            \App\Enums\CustomRequestStatus::InProduction,
                            \App\Enums\CustomRequestStatus::Fitting => 'bg-emerald-50 text-emerald-700 ring-emerald-600/15 dark:bg-emerald-500/10 dark:text-emerald-300',
                            \App\Enums\CustomRequestStatus::Ready => 'bg-cyan-50 text-cyan-700 ring-cyan-600/15 dark:bg-cyan-500/10 dark:text-cyan-300',
                            \App\Enums\CustomRequestStatus::Completed => 'bg-zinc-100 text-zinc-700 ring-zinc-600/10 dark:bg-zinc-800 dark:text-zinc-300',
                            \App\Enums\CustomRequestStatus::Declined,
                            \App\Enums\CustomRequestStatus::Cancelled => 'bg-red-50 text-red-700 ring-red-600/15 dark:bg-red-500/10 dark:text-red-300',
                        };
                        $isOverdue = $customRequest->desired_date?->isPast()
                            && ! in_array($customRequest->status, [
                                \App\Enums\CustomRequestStatus::Completed,
                                \App\Enums\CustomRequestStatus::Declined,
                                \App\Enums\CustomRequestStatus::Cancelled,
                            ], true);
                    @endphp

                    <article class="group p-4 transition hover:bg-zinc-50/80 dark:hover:bg-zinc-800/40 sm:p-6">
                        <div class="grid gap-5 lg:grid-cols-[minmax(0,1.65fr)_minmax(9rem,.65fr)_minmax(10rem,.75fr)_auto] lg:items-center">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-[11px] font-extrabold ring-1 ring-inset {{ $badgeClasses }}">{{ $customRequest->status->label() }}</span>
                                    <span class="text-xs font-bold tracking-wide text-zinc-400">{{ $customRequest->reference }}</span>
                                    @if($customRequest->unread_messages_count > 0)
                                        <span class="rounded-full bg-asonex-wine px-2 py-0.5 text-[10px] font-extrabold text-white">{{ $customRequest->unread_messages_count }} new</span>
                                    @endif
                                </div>
                                <a href="{{ route('designer.custom-requests.show', $customRequest) }}" class="mt-3 block truncate font-display text-xl font-semibold text-zinc-950 transition group-hover:text-asonex-emerald dark:text-white">{{ $customRequest->outfit_type }}</a>
                                <div class="mt-2 flex min-w-0 items-center gap-2 text-sm text-zinc-500">
                                    <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-asonex-ivory text-xs font-extrabold text-asonex-emerald">{{ str($customRequest->user->name)->substr(0, 1)->upper() }}</span>
                                    <span class="truncate font-semibold text-zinc-700 dark:text-zinc-300">{{ $customRequest->user->name }}</span>
                                    @if($customRequest->occasion)
                                        <span aria-hidden="true" class="text-zinc-300">•</span>
                                        <span class="truncate">{{ $customRequest->occasion }}</span>
                                    @endif
                                </div>
                            </div>

                            <div>
                                <p class="text-[11px] font-extrabold uppercase tracking-wide text-zinc-400">Budget</p>
                                <p class="mt-1.5 font-bold text-zinc-900 dark:text-white">{{ $customRequest->formattedBudget() ?? 'Open budget' }}</p>
                                <p class="mt-1 text-xs text-zinc-500">{{ $customRequest->quantity }} {{ str('piece')->plural($customRequest->quantity) }}</p>
                            </div>

                            <div>
                                <p class="text-[11px] font-extrabold uppercase tracking-wide text-zinc-400">Needed & fulfilment</p>
                                <p @class(['mt-1.5 text-sm font-bold', 'text-red-600' => $isOverdue, 'text-zinc-900 dark:text-white' => ! $isOverdue])>
                                    {{ $customRequest->desired_date?->format('d M Y') ?? 'Flexible date' }}
                                    @if($isOverdue)<span class="ml-1 text-[10px] uppercase">Overdue</span>@endif
                                </p>
                                <p class="mt-1 text-xs text-zinc-500">{{ $customRequest->fulfilment_method->label() }}</p>
                            </div>

                            <a href="{{ route('designer.custom-requests.show', $customRequest) }}" class="inline-flex h-11 items-center justify-center gap-2 rounded-xl border border-zinc-200 px-4 text-sm font-extrabold text-zinc-800 transition hover:border-asonex-emerald hover:bg-asonex-emerald hover:text-white dark:border-zinc-700 dark:text-zinc-200">
                                Open request
                                <svg class="size-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m7 4 6 6-6 6"></path></svg>
                            </a>
                        </div>
                    </article>
                @empty
                    <div class="px-5 py-16 text-center sm:py-20">
                        <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-asonex-ivory text-asonex-emerald">
                            <svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M9 3h6l1 3h3a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h3l1-3Z"></path><path d="M8 13h8M8 17h5"></path></svg>
                        </span>
                        <h3 class="mt-5 font-display text-xl font-semibold text-zinc-950 dark:text-white">No matching requests</h3>
                        <p class="mx-auto mt-2 max-w-sm text-sm leading-6 text-zinc-500">Try another queue or clear the search and fulfilment filters.</p>
                        <a href="{{ route('designer.custom-requests.index') }}" class="mt-5 inline-flex rounded-xl bg-asonex-emerald px-5 py-3 text-sm font-extrabold text-white">View all requests</a>
                    </div>
                @endforelse
            </div>

            @if($customRequests->hasPages())
                <div class="border-t border-zinc-200 px-4 py-4 dark:border-zinc-700 sm:px-6">{{ $customRequests->links() }}</div>
            @endif
        </section>
    </div>
</x-layouts::app>
