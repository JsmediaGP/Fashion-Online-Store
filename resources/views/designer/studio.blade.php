<x-layouts::app :title="__('Designer studio')">
    <div class="mx-auto w-full max-w-7xl space-y-8 px-4 py-8 sm:px-6 lg:py-10">
        <header class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-sm font-bold uppercase tracking-[0.16em] text-[#6A0D2B]">Designer studio</p>
                <h1 class="mt-2 font-display text-4xl font-semibold tracking-tight text-zinc-950 dark:text-white">{{ $profile->brand_name }}</h1>
                <p class="mt-2 text-base text-zinc-600 dark:text-zinc-300">Your workspace for collections, custom requests and orders.</p>
            </div>
            <div class="flex flex-wrap gap-3">
                @if ($profile->is_published)
                    <flux:button :href="route('designers.show', $profile)" variant="filled" target="_blank">View storefront</flux:button>
                @endif
                <flux:button :href="route('designer.products.create')" variant="primary" wire:navigate>Add product</flux:button>
            </div>
        </header>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ([['Products', (string) $productsCount], ['Open orders', (string) $openOrdersCount], ['Custom requests', '0'], ['Available balance', '₦0']] as [$label, $value])
                <div class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
                    <p class="text-sm font-medium text-zinc-500">{{ $label }}</p>
                    <p class="mt-3 text-3xl font-semibold tracking-tight text-zinc-950 dark:text-white">{{ $value }}</p>
                </div>
            @endforeach
        </div>

        <div class="grid gap-6 lg:grid-cols-[1.25fr_0.75fr]">
            <section class="rounded-3xl border border-zinc-200 bg-white p-6 sm:p-8 dark:border-zinc-700 dark:bg-zinc-900">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="font-display text-2xl font-semibold text-zinc-950 dark:text-white">Prepare your studio</h2>
                        <p class="mt-1 text-sm text-zinc-500">Complete these steps before your first collection goes live.</p>
                    </div>
                    <span class="rounded-full bg-zinc-100 px-3 py-1 text-sm font-semibold text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">{{ $profile->profile_completed_at ? '3' : '1' }} of 4</span>
                </div>

                <div class="mt-7 divide-y divide-zinc-200 dark:divide-zinc-700">
                    @foreach ([
                        ['Designer application approved', true],
                        ['Complete your business profile', (bool) $profile->profile_completed_at],
                        ['Publish your public storefront', $profile->is_published],
                        ['Create your first product', $hasProducts],
                    ] as [$step, $complete])
                        <div class="flex items-center gap-4 py-4 first:pt-0 last:pb-0">
                            <span class="flex size-7 items-center justify-center rounded-full {{ $complete ? 'bg-emerald-600 text-white' : 'border border-zinc-300 text-zinc-400 dark:border-zinc-600' }}">{{ $complete ? '✓' : '' }}</span>
                            <span class="font-medium {{ $complete ? 'text-zinc-500 line-through' : 'text-zinc-900 dark:text-white' }}">{{ $step }}</span>
                        </div>
                    @endforeach
                </div>
            </section>

            <aside class="rounded-3xl bg-[#1B1B1B] p-6 text-white sm:p-8">
                <p class="text-sm font-bold uppercase tracking-[0.14em] text-[#D4AF37]">Your storefront</p>
                <h2 class="mt-4 font-display text-3xl font-semibold">A professional home for your brand.</h2>
                <p class="mt-4 text-sm leading-6 text-white/65">Your public page will bring together your story, ready-to-wear pieces and made-to-measure services.</p>
                <div class="mt-8 border-t border-white/10 pt-5 text-sm text-white/50">
                    @if ($profile->is_published)
                        Your storefront is live at /designers/{{ $profile->slug }}
                    @else
                        Complete your business profile to publish your storefront.
                    @endif
                </div>
            </aside>
        </div>

        <section class="overflow-hidden rounded-3xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-zinc-200 px-6 py-5 dark:border-zinc-700">
                <div>
                    <h2 class="font-display text-2xl font-semibold text-zinc-950 dark:text-white">Recent orders</h2>
                    <p class="mt-1 text-sm text-zinc-500">The latest purchases assigned to your brand.</p>
                </div>
                <flux:button :href="route('designer.orders.index')" variant="ghost" wire:navigate>View all orders</flux:button>
            </div>

            @if ($recentOrders->isEmpty())
                <div class="px-6 py-10 text-center">
                    <p class="font-medium text-zinc-900 dark:text-white">No orders yet</p>
                    <p class="mt-2 text-sm text-zinc-500">New customer purchases will appear here automatically.</p>
                </div>
            @else
                <div class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @foreach ($recentOrders as $order)
                        <a href="{{ route('designer.orders.show', $order->reference) }}" class="grid gap-3 px-6 py-4 transition hover:bg-zinc-50 sm:grid-cols-[1fr_1fr_auto] sm:items-center dark:hover:bg-zinc-800/60">
                            <div>
                                <p class="font-semibold text-zinc-950 dark:text-white">{{ $order->reference }}</p>
                                <p class="mt-1 text-sm text-zinc-500">{{ $order->order->contact_name }}</p>
                            </div>
                            <div class="text-sm text-zinc-500">{{ $order->order->placed_at->format('d M Y, g:i A') }}</div>
                            <div class="sm:text-right">
                                <p class="font-semibold text-zinc-950 dark:text-white">{{ $order->formattedTotal() }}</p>
                                <p class="mt-1 text-sm text-[#6A0D2B]">{{ $order->status->label() }}</p>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
</x-layouts::app>
