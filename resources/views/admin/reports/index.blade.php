<x-layouts::app title="Reports">
    <div class="designer-page">
        <header class="designer-page-header">
            <p class="designer-eyebrow">Finance</p>
            <h1 class="designer-page-title">Reports</h1>
            <p class="designer-page-copy">Sales, fees, refunds and payouts for any period, with downloads for your accountant.</p>
        </header>

        <form method="GET" action="{{ route('admin.reports.index') }}" class="designer-panel grid gap-4 p-5 sm:grid-cols-[1fr_1fr_auto] sm:items-end sm:p-6">
            <label class="designer-label">From<input type="date" name="from" value="{{ $from->toDateString() }}" class="designer-input mt-2"></label>
            <label class="designer-label">Until<input type="date" name="until" value="{{ $until->toDateString() }}" class="designer-input mt-2"></label>
            <button class="designer-button">Show</button>
        </form>

        <div class="grid gap-4 min-[480px]:grid-cols-2 2xl:grid-cols-4">
            @foreach ([['Paid orders', number_format($summary['orders'])], ['Items sold', '₦'.number_format($summary['order_value'] / 100, 2)], ['Money collected', '₦'.number_format($summary['collected'] / 100, 2)], ['Platform fees earned', '₦'.number_format($summary['fees'] / 100, 2)], ['Coupon discounts', '₦'.number_format($summary['fee_discounts'] / 100, 2)], ['Refunded', '₦'.number_format($summary['refunded'] / 100, 2)], ['Paid to designers', '₦'.number_format($summary['paid_out'] / 100, 2)], ['Waiting to be paid (now)', '₦'.number_format($summary['waiting_payout'] / 100, 2)]] as [$label, $value])
                <div class="designer-stat-card"><p class="text-sm font-semibold text-zinc-500 dark:text-zinc-400">{{ $label }}</p><p class="mt-1 font-display text-xl font-semibold text-asonex-charcoal dark:text-white">{{ $value }}</p></div>
            @endforeach
        </div>

        <section class="designer-panel p-5 sm:p-6">
            <h2 class="designer-section-title !text-xl">Download CSV</h2>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">For {{ $from->format('j M Y') }} to {{ $until->format('j M Y') }}. Opens in Excel or Google Sheets.</p>
            <div class="mt-4 grid gap-3 min-[480px]:grid-cols-2 lg:grid-cols-4">
                @foreach (['orders' => 'Paid orders', 'payments' => 'Payments', 'refunds' => 'Refunds', 'payouts' => 'Designer payouts'] as $report => $label)
                    <a href="{{ route('admin.reports.export', ['report' => $report, 'from' => $from->toDateString(), 'until' => $until->toDateString()]) }}" class="designer-button-outline"><flux:icon.arrow-down-tray class="size-4" /> {{ $label }}</a>
                @endforeach
            </div>
        </section>

        <section class="designer-panel overflow-hidden">
            <div class="designer-panel-header"><h2 class="designer-section-title !text-xl">By designer</h2></div>
            <div class="divide-y divide-asonex-gold/15">
                @forelse ($designers as $designer)
                    <div class="grid gap-2 px-5 py-4 text-sm sm:px-6 md:grid-cols-[minmax(0,1fr)_auto_auto_auto] md:items-center md:gap-6">
                        <p class="font-semibold break-words text-asonex-charcoal dark:text-white">{{ $designer['brand'] }}</p>
                        <p class="md:text-right"><span class="text-zinc-500 dark:text-zinc-400">Orders</span> <strong>{{ $designer['orders'] }}</strong></p>
                        <p class="md:text-right"><span class="text-zinc-500 dark:text-zinc-400">Sales</span> <strong>₦{{ number_format($designer['sales'] / 100, 2) }}</strong></p>
                        <p class="md:text-right"><span class="text-zinc-500 dark:text-zinc-400">Paid out</span> <strong>₦{{ number_format($designer['paid_out'] / 100, 2) }}</strong></p>
                    </div>
                @empty
                    <p class="px-6 py-12 text-center text-sm text-zinc-500 dark:text-zinc-400">No sales or payouts in this period.</p>
                @endforelse
            </div>
        </section>
    </div>
</x-layouts::app>
