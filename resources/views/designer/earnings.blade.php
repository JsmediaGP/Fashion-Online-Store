<x-layouts::app title="Earnings">
    <div class="designer-page">
        <header class="designer-page-header">
            <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="designer-eyebrow">Your money</p>
                    <h1 class="designer-page-title">Earnings</h1>
                    <p class="designer-page-copy">See what each order earned, what was sent to your bank and what is still to come.</p>
                </div>
                <a href="{{ route('designer.payout-account') }}" class="designer-action-primary">Payout details</a>
            </div>
        </header>

        @unless ($profile->payoutAccount?->isVerified())
            <div class="designer-notice">{{ $profile->payoutAccount ? 'Payout details: '.$profile->payoutAccount->status->label().'.' : 'Add your bank and identity details.' }} Payments start once they are verified. <a href="{{ route('designer.payout-account') }}" class="font-bold underline">Open payout details</a></div>
        @endunless
        @if ($summary['owing'] > 0)<div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-800 dark:border-red-900 dark:bg-red-950/40 dark:text-red-200">You owe Asonex ₦{{ number_format($summary['owing'] / 100, 2) }}. It will be taken from your next payments.</div>@endif

        <div class="grid gap-4 min-[480px]:grid-cols-2 2xl:grid-cols-4">
            @foreach ([['Held until orders finish', 'held', 'lock-closed'], ['Ready to be paid', 'available', 'wallet'], ['Being processed', 'processing', 'clock'], ['Sent to your bank', 'paid', 'check-circle']] as [$label, $key, $icon])
                <div class="designer-stat-card"><span class="designer-stat-icon"><flux:icon :name="$icon" class="size-5" /></span><p class="mt-4 text-sm font-semibold text-zinc-500 dark:text-zinc-400">{{ $label }}</p><p class="mt-1 font-display text-xl font-semibold text-asonex-charcoal sm:text-2xl dark:text-white">₦{{ number_format($summary[$key] / 100, 2) }}</p></div>
            @endforeach
        </div>

        <section class="designer-panel overflow-hidden">
            <div class="designer-panel-header"><h2 class="designer-section-title">Money by order</h2></div>
            <ul class="divide-y divide-asonex-gold/15 md:hidden">
                @forelse ($orders as $order)
                    <li class="px-5 py-4 text-sm">
                        <a href="{{ route('designer.orders.show', $order->reference) }}" class="inline-flex min-h-10 items-center font-semibold break-all text-asonex-emerald dark:text-asonex-gold">{{ $order->reference }}</a>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ $order->status->label() }}@if ($order->payout_status) · {{ $order->payout_status->label() }}@endif</p>
                        <dl class="mt-3 grid grid-cols-2 gap-x-4 gap-y-2 tabular-nums">
                            @foreach (['Value' => $order->formattedTotal(), 'Deducted' => '₦'.number_format(($order->payout_deduction_minor + $order->recoveredMinor()) / 100, 2), 'Sent' => '₦'.number_format($order->sentMinor() / 100, 2), 'Being processed' => '₦'.number_format($order->beingSentMinor() / 100, 2), 'Remaining' => '₦'.number_format($order->remainingMinor() / 100, 2)] as $label => $amount)
                                <div @class(['col-span-2 flex items-center justify-between border-t border-asonex-gold/15 pt-2 font-bold' => $loop->last])><dt class="text-xs text-zinc-500 dark:text-zinc-400">{{ $label }}</dt><dd class="font-semibold text-asonex-charcoal dark:text-white">{{ $amount }}</dd></div>
                            @endforeach
                        </dl>
                    </li>
                @empty
                    <li class="px-6 py-12 text-center text-sm text-zinc-500 dark:text-zinc-400">Paid orders will appear here.</li>
                @endforelse
            </ul>
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full min-w-[46rem] text-sm">
                    <thead class="bg-asonex-ivory/60 text-left text-xs uppercase tracking-wide text-zinc-500 dark:bg-white/5 dark:text-zinc-400"><tr><th scope="col" class="px-5 py-3 sm:px-6">Order</th><th scope="col" class="px-4 py-3 text-right">Value</th><th scope="col" class="px-4 py-3 text-right">Deducted</th><th scope="col" class="px-4 py-3 text-right">Sent</th><th scope="col" class="px-4 py-3 text-right">Being processed</th><th scope="col" class="px-5 py-3 text-right sm:px-6">Remaining</th></tr></thead>
                    <tbody class="divide-y divide-asonex-gold/15">
                        @forelse ($orders as $order)
                            <tr>
                                <th scope="row" class="px-5 py-4 text-left font-semibold sm:px-6"><a href="{{ route('designer.orders.show', $order->reference) }}" class="text-asonex-emerald hover:underline dark:text-asonex-gold">{{ $order->reference }}</a><span class="mt-1 block text-xs font-normal text-zinc-500 dark:text-zinc-400">{{ $order->status->label() }}@if ($order->payout_status) · {{ $order->payout_status->label() }}@endif</span></th>
                                <td class="px-4 py-4 text-right tabular-nums">{{ $order->formattedTotal() }}</td>
                                <td class="px-4 py-4 text-right tabular-nums">₦{{ number_format(($order->payout_deduction_minor + $order->recoveredMinor()) / 100, 2) }}</td>
                                <td class="px-4 py-4 text-right tabular-nums">₦{{ number_format($order->sentMinor() / 100, 2) }}</td>
                                <td class="px-4 py-4 text-right tabular-nums">₦{{ number_format($order->beingSentMinor() / 100, 2) }}</td>
                                <td class="px-5 py-4 text-right font-bold tabular-nums sm:px-6">₦{{ number_format($order->remainingMinor() / 100, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-6 py-12 text-center text-zinc-500 dark:text-zinc-400">Paid orders will appear here.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($orders->hasPages())<div class="border-t border-asonex-gold/15 p-5">{{ $orders->links() }}</div>@endif
        </section>

        <section class="designer-panel overflow-hidden">
            <div class="designer-panel-header"><div><h2 class="designer-section-title">Statement</h2><p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Every movement on your account. Entries are never changed.</p></div><a href="{{ route('designer.earnings.export') }}" class="designer-button-outline w-fit"><flux:icon.arrow-down-tray class="size-4" /> Download CSV</a></div>
            <ol class="divide-y divide-asonex-gold/15">
                @forelse ($entries as $entry)
                    <li class="flex flex-col gap-2 px-5 py-4 text-sm min-[480px]:flex-row min-[480px]:items-center min-[480px]:justify-between min-[480px]:gap-4 sm:px-6">
                        <div class="min-w-0"><p class="font-semibold text-asonex-charcoal dark:text-white">{{ $entry->description }}</p><p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">{{ $entry->type->label() }} · {{ $entry->created_at->format('d M Y, g:i A') }}</p></div>
                        <div class="shrink-0 tabular-nums min-[480px]:text-right"><p @class(['font-bold', 'text-emerald-700 dark:text-emerald-300' => $entry->amount_minor > 0, 'text-red-700 dark:text-red-300' => $entry->amount_minor < 0])>{{ $entry->amount_minor > 0 ? '+' : '−' }}₦{{ number_format(abs($entry->amount_minor) / 100, 2) }}</p><p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">Balance {{ $entry->balance_after_minor < 0 ? '−' : '' }}₦{{ number_format(abs($entry->balance_after_minor) / 100, 2) }}</p></div>
                    </li>
                @empty
                    <li class="px-6 py-12 text-center text-sm text-zinc-500 dark:text-zinc-400">No movements yet.</li>
                @endforelse
            </ol>
            @if ($entries->hasPages())<div class="border-t border-asonex-gold/15 p-5">{{ $entries->links() }}</div>@endif
        </section>
    </div>
</x-layouts::app>
