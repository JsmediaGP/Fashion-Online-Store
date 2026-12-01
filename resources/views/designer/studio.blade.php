<x-layouts::app :title="__('Designer studio')">
    @php
        $studioSteps = [true, (bool) $profile->profile_completed_at, $profile->hasPayoutDetails(), $profile->is_published, $hasProducts];
        $completedSteps = collect($studioSteps)->filter()->count();
    @endphp

    <div class="designer-page">
        <header class="designer-page-header">
            <div class="flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="designer-eyebrow">Asonex designer studio</p>
                    <h1 class="designer-page-title">Welcome back, {{ $profile->brand_name }}</h1>
                    <p class="designer-page-copy">Manage your catalogue, custom commissions and customer orders from one focused workspace.</p>
                </div>
                <div class="flex flex-col gap-3 min-[420px]:flex-row">
                @if ($profile->is_published)
                        <a href="{{ route('designers.show', $profile) }}" target="_blank" class="designer-action-secondary">
                            <flux:icon.arrow-top-right-on-square class="size-4" /> View storefront
                        </a>
                @endif
                    <a href="{{ route('designer.products.create') }}" class="designer-action-primary" wire:navigate>
                        <flux:icon.plus class="size-4" /> Add product
                    </a>
                </div>
            </div>
        </header>

        @unless ($profile->hasPayoutDetails())
            <div role="alert" class="flex flex-col gap-3 rounded-2xl border border-amber-300 bg-amber-50 p-5 text-amber-950 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-sm font-semibold">{{ $profile->payoutAccount ? 'Your bank details need changes.' : 'Add your bank details.' }} You cannot publish, sell or start orders until you do.</p>
                <a href="{{ route('designer.payout-account') }}" class="designer-button shrink-0">Add bank details</a>
            </div>
        @endunless

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ([
                ['Products', number_format($productsCount), 'shopping-bag', route('designer.products.index')],
                ['Open orders', number_format($openOrdersCount), 'clipboard-document-list', route('designer.orders.index')],
                ['Custom requests', number_format($activeCustomRequestsCount), 'scissors', route('designer.custom-requests.index')],
                ['Paid sales', '₦'.number_format($paidSalesMinor / 100), 'banknotes', route('designer.orders.index')],
            ] as [$label, $value, $icon, $url])
                <a href="{{ $url }}" class="designer-stat-card group">
                    <div class="flex items-start justify-between gap-4">
                        <span class="designer-stat-icon"><flux:icon :name="$icon" class="size-5" /></span>
                        <flux:icon.arrow-up-right class="size-4 text-zinc-300 transition group-hover:text-asonex-gold" />
                    </div>
                    <p class="mt-5 text-sm font-semibold text-zinc-500 dark:text-zinc-400">{{ $label }}</p>
                    <p class="mt-1 font-display text-2xl font-semibold tracking-tight 2xl:text-3xl text-asonex-charcoal dark:text-white">{{ $value }}</p>
                </a>
            @endforeach
        </div>

        <div class="grid gap-6 xl:grid-cols-[minmax(0,1.25fr)_minmax(18rem,0.75fr)]">
            <section class="designer-panel overflow-hidden">
                <div class="designer-panel-header">
                    <div>
                        <p class="designer-eyebrow !text-asonex-wine dark:!text-asonex-gold">Studio setup</p>
                        <h2 class="mt-1 font-display text-2xl font-semibold text-asonex-charcoal dark:text-white">Prepare your studio</h2>
                        <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">A complete profile helps customers trust your brand.</p>
                    </div>
                    <span class="designer-pill">{{ $completedSteps }} of 5 complete</span>
                </div>

                <div class="divide-y divide-asonex-gold/15 px-5 sm:px-6">
                    @foreach ([
                        ['Designer application approved', true, null],
                        ['Complete your business profile', (bool) $profile->profile_completed_at, route('designer.business-profile')],
                        ['Add your bank details', $profile->hasPayoutDetails(), route('designer.payout-account')],
                        ['Publish your public storefront', $profile->is_published, route('designer.business-profile')],
                        ['Create your first product', $hasProducts, route('designer.products.create')],
                    ] as [$step, $complete, $url])
                        <div class="flex items-center gap-4 py-4">
                            <span class="flex size-8 shrink-0 items-center justify-center rounded-full {{ $complete ? 'bg-asonex-emerald text-white' : 'border border-asonex-gold/40 bg-asonex-ivory text-asonex-gold dark:bg-white/5' }}">
                                @if ($complete)<flux:icon.check class="size-4" />@else<span class="size-2 rounded-full bg-current"></span>@endif
                            </span>
                            <span class="min-w-0 flex-1 font-semibold {{ $complete ? 'text-zinc-500 dark:text-zinc-400' : 'text-asonex-charcoal dark:text-white' }}">{{ $step }}</span>
                            @if (! $complete && $url)
                                <a href="{{ $url }}" class="inline-flex min-h-11 items-center text-sm font-bold text-asonex-emerald hover:text-asonex-wine dark:text-asonex-gold dark:hover:text-white" wire:navigate>Complete</a>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>

            <aside class="relative overflow-hidden rounded-[1.5rem] bg-asonex-charcoal p-6 text-white shadow-sm sm:p-7">
                <span class="absolute -right-12 -top-12 size-36 rounded-full border border-asonex-gold/20"></span>
                <span class="designer-eyebrow">Public storefront</span>
                <h2 class="mt-3 max-w-sm font-display text-3xl font-semibold leading-tight">Your brand deserves a polished home.</h2>
                <p class="mt-4 text-sm leading-6 text-white/65">Keep your story, fulfilment details and collections current so shoppers know exactly what to expect.</p>
                <div class="mt-7 border-t border-white/10 pt-5 text-sm leading-6 text-white/55">
                    @if ($profile->is_published)
                        <span class="mb-2 inline-flex items-center gap-2 font-bold text-emerald-300"><span class="size-2 rounded-full bg-emerald-400"></span>Storefront live</span>
                        <p>/designers/{{ $profile->slug }}</p>
                    @else
                        Complete your business profile to publish your storefront.
                    @endif
                </div>
            </aside>
        </div>

        <section class="designer-panel overflow-hidden">
            <div class="designer-panel-header">
                <div>
                    <p class="designer-eyebrow !text-asonex-wine dark:!text-asonex-gold">Latest activity</p>
                    <h2 class="mt-1 font-display text-2xl font-semibold text-asonex-charcoal dark:text-white">Recent orders</h2>
                    <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">The latest purchases assigned to your brand.</p>
                </div>
                <a href="{{ route('designer.orders.index') }}" class="inline-flex min-h-11 items-center gap-2 text-sm font-bold text-asonex-emerald hover:text-asonex-wine dark:text-asonex-gold dark:hover:text-white" wire:navigate>View all orders <flux:icon.arrow-right class="size-4" /></a>
            </div>

            @if ($recentOrders->isEmpty())
                <div class="px-6 py-10 text-center">
                    <p class="font-medium text-zinc-900 dark:text-white">No orders yet</p>
                    <p class="mt-2 text-sm text-zinc-500 dark:text-zinc-400">New customer purchases will appear here automatically.</p>
                </div>
            @else
                <div class="divide-y divide-asonex-gold/15">
                    @foreach ($recentOrders as $order)
                        <a href="{{ route('designer.orders.show', $order->reference) }}" class="grid gap-3 px-5 py-5 transition hover:bg-asonex-ivory/60 sm:grid-cols-[1fr_1fr_auto] sm:items-center sm:px-6 dark:hover:bg-white/5">
                            <div>
                                <p class="font-bold text-asonex-charcoal dark:text-white">{{ $order->reference }}</p>
                                <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ $order->order->contact_name }}</p>
                            </div>
                            <div class="text-sm text-zinc-500 dark:text-zinc-400">{{ $order->order->placed_at->format('d M Y, g:i A') }}</div>
                            <div class="sm:text-right">
                                <p class="font-bold text-asonex-charcoal dark:text-white">{{ $order->formattedTotal() }}</p>
                                <span class="mt-1 inline-flex rounded-full bg-asonex-ivory px-2.5 py-1 text-xs font-bold text-asonex-wine dark:text-asonex-gold dark:bg-white/10">{{ $order->status->label() }}</span>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
</x-layouts::app>
