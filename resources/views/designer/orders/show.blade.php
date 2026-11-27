<x-layouts::app :title="__('Order :reference', ['reference' => $designerOrder->reference])">
    <div class="mx-auto w-full max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:py-10">
        @if (session('status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-200">{{ session('status') }}</div>
        @endif

        <header class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <a href="{{ route('designer.orders.index') }}" class="text-sm font-semibold text-[#70263d]">All orders</a>
                <h1 class="mt-3 font-display text-3xl font-semibold tracking-tight text-zinc-950 sm:text-4xl dark:text-white">{{ $designerOrder->reference }}</h1>
                <p class="mt-2 text-sm text-zinc-500">Marketplace order {{ $designerOrder->order->order_number }} · {{ $designerOrder->order->placed_at->format('d M Y, g:i A') }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-full bg-[#f2ece4] px-3 py-1.5 text-sm font-semibold text-[#675345]">{{ $designerOrder->status->label() }}</span>
                <span class="rounded-full px-3 py-1.5 text-sm font-semibold {{ $designerOrder->order->payment_status === \App\Enums\PaymentStatus::Paid ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-900' }}">Payment {{ strtolower($designerOrder->order->payment_status->label()) }}</span>
            </div>
        </header>

        <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
            <div class="space-y-6">
                <section class="overflow-hidden rounded-3xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
                    <div class="border-b border-zinc-200 px-6 py-5 dark:border-zinc-700">
                        <h2 class="font-display text-2xl font-semibold text-zinc-950 dark:text-white">Items</h2>
                    </div>
                    <div class="divide-y divide-zinc-200 dark:divide-zinc-700">
                        @foreach ($designerOrder->items as $item)
                            <div class="flex gap-4 px-6 py-5">
                                <div class="size-20 shrink-0 overflow-hidden rounded-xl bg-zinc-100 dark:bg-zinc-800">
                                    @if ($item->image_path)<img src="{{ asset('storage/'.$item->image_path) }}" alt="{{ $item->product_name }}" class="size-full object-cover" />@endif
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="font-semibold text-zinc-950 dark:text-white">{{ $item->product_name }}</p>
                                    <p class="mt-1 text-sm text-zinc-500">Size {{ $item->size }} · {{ $item->color_name }} · Qty {{ $item->quantity }}</p>
                                    <p class="mt-2 font-semibold text-zinc-950 dark:text-white">₦{{ number_format($item->line_total_minor / 100, 2) }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="flex items-center justify-between border-t border-zinc-200 bg-zinc-50 px-6 py-5 dark:border-zinc-700 dark:bg-zinc-800/50">
                        <span class="font-medium text-zinc-600 dark:text-zinc-300">Your order total</span>
                        <span class="text-xl font-bold text-zinc-950 dark:text-white">{{ $designerOrder->formattedTotal() }}</span>
                    </div>
                </section>

                <section class="grid gap-6 sm:grid-cols-2">
                    <div class="rounded-3xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                        <h2 class="font-display text-xl font-semibold text-zinc-950 dark:text-white">Customer</h2>
                        <div class="mt-4 space-y-2 text-sm leading-6 text-zinc-600 dark:text-zinc-300">
                            <p class="font-semibold text-zinc-950 dark:text-white">{{ $designerOrder->order->contact_name }}</p>
                            <p>{{ $designerOrder->order->contact_phone }}</p>
                            <p>{{ $designerOrder->order->contact_email }}</p>
                        </div>
                        @if ($designerOrder->order->customer_note)
                            <div class="mt-5 border-t border-zinc-200 pt-4 dark:border-zinc-700">
                                <p class="text-sm font-semibold text-zinc-950 dark:text-white">Customer note</p>
                                <p class="mt-2 text-sm leading-6 text-zinc-500">{{ $designerOrder->order->customer_note }}</p>
                            </div>
                        @endif
                    </div>

                    <div class="rounded-3xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                        <h2 class="font-display text-xl font-semibold text-zinc-950 dark:text-white">{{ $designerOrder->fulfilment_method->label() }}</h2>
                        @if ($designerOrder->fulfilment_method === \App\Enums\FulfilmentMethod::Delivery)
                            <p class="mt-4 text-sm leading-6 text-zinc-600 dark:text-zinc-300">{{ $designerOrder->order->address_line_one }}@if ($designerOrder->order->address_line_two), {{ $designerOrder->order->address_line_two }}@endif<br>{{ $designerOrder->order->city }}, {{ $designerOrder->order->state }}</p>
                            @if ($designerOrder->order->delivery_instructions)<p class="mt-4 text-sm leading-6 text-zinc-500">{{ $designerOrder->order->delivery_instructions }}</p>@endif
                        @else
                            <p class="mt-4 text-sm leading-6 text-zinc-600 dark:text-zinc-300">The customer will collect from:<br><strong>{{ $designerOrder->pickup_address ?: 'Your confirmed pickup location' }}</strong></p>
                        @endif
                        @if ($designerOrder->tracking_reference)<p class="mt-4 text-sm"><span class="text-zinc-500">Tracking:</span> <strong class="text-zinc-950 dark:text-white">{{ $designerOrder->tracking_reference }}</strong></p>@endif
                    </div>
                </section>
            </div>

            <aside class="space-y-6 lg:sticky lg:top-8">
                <section class="rounded-3xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                    <h2 class="font-display text-xl font-semibold text-zinc-950 dark:text-white">Fulfilment action</h2>

                    @if ($designerOrder->status === \App\Enums\OrderStatus::AwaitingPayment)
                        <div class="mt-5 rounded-xl bg-amber-50 p-4 text-sm leading-6 text-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                            Payment has not been confirmed. You can review this order now, but fulfilment actions remain locked.
                        </div>
                    @elseif ($availableTransitions === [])
                        <div class="mt-5 rounded-xl bg-zinc-100 p-4 text-sm leading-6 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">
                            This order has reached its final status. No further action is required.
                        </div>
                    @else
                        @error('status')<p class="mt-4 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700 dark:bg-red-950/40 dark:text-red-200">{{ $message }}</p>@enderror

                        @foreach ($availableTransitions as $nextStatus)
                            @if ($nextStatus !== \App\Enums\OrderStatus::Cancelled)
                                <form method="POST" action="{{ route('designer.orders.status.update', $designerOrder->reference) }}" class="mt-5 space-y-4">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="{{ $nextStatus->value }}" />

                                    @if ($nextStatus === \App\Enums\OrderStatus::Shipped)
                                        <div>
                                            <label for="tracking_reference" class="text-sm font-semibold text-zinc-900 dark:text-white">Tracking reference <span class="font-normal text-zinc-400">(optional)</span></label>
                                            <input id="tracking_reference" name="tracking_reference" value="{{ old('tracking_reference') }}" class="mt-2 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-3 text-sm text-zinc-950 focus:border-[#70263d] focus:ring-[#70263d] dark:border-zinc-600 dark:bg-zinc-800 dark:text-white" />
                                            @error('tracking_reference')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                                        </div>
                                    @endif

                                    @if (in_array($nextStatus, [\App\Enums\OrderStatus::Shipped, \App\Enums\OrderStatus::ReadyForPickup], true))
                                        <div>
                                            <label for="fulfilment_note" class="text-sm font-semibold text-zinc-900 dark:text-white">Customer update <span class="font-normal text-zinc-400">(optional)</span></label>
                                            <textarea id="fulfilment_note" name="fulfilment_note" rows="3" class="mt-2 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-3 text-sm text-zinc-950 focus:border-[#70263d] focus:ring-[#70263d] dark:border-zinc-600 dark:bg-zinc-800 dark:text-white">{{ old('fulfilment_note') }}</textarea>
                                            @error('fulfilment_note')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                                        </div>
                                    @endif

                                    <button type="submit" class="w-full rounded-xl bg-[#70263d] px-4 py-3 text-sm font-bold text-white transition hover:bg-[#5d1f34]">
                                        {{ match ($nextStatus) {
                                            \App\Enums\OrderStatus::Processing => 'Start processing',
                                            \App\Enums\OrderStatus::Shipped => 'Mark as shipped',
                                            \App\Enums\OrderStatus::ReadyForPickup => 'Mark ready for pickup',
                                            \App\Enums\OrderStatus::Delivered => 'Mark as delivered',
                                            default => $nextStatus->label(),
                                        } }}
                                    </button>
                                </form>
                            @endif
                        @endforeach

                        @if (in_array(\App\Enums\OrderStatus::Cancelled, $availableTransitions, true))
                            <details class="mt-5 border-t border-zinc-200 pt-5 dark:border-zinc-700">
                                <summary class="cursor-pointer text-sm font-semibold text-red-700 dark:text-red-300">Cancel this order</summary>
                                <form method="POST" action="{{ route('designer.orders.status.update', $designerOrder->reference) }}" class="mt-4 space-y-3">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="cancelled" />
                                    <label for="cancellation_reason" class="text-sm font-semibold text-zinc-900 dark:text-white">Reason for cancellation</label>
                                    <textarea id="cancellation_reason" name="cancellation_reason" rows="3" required class="w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-3 text-sm text-zinc-950 focus:border-red-600 focus:ring-red-600 dark:border-zinc-600 dark:bg-zinc-800 dark:text-white">{{ old('cancellation_reason') }}</textarea>
                                    @error('cancellation_reason')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                                    <button type="submit" class="w-full rounded-xl border border-red-300 px-4 py-3 text-sm font-bold text-red-700 transition hover:bg-red-50 dark:border-red-800 dark:text-red-300 dark:hover:bg-red-950/30">Confirm cancellation</button>
                                </form>
                            </details>
                        @endif
                    @endif
                </section>

                <section class="rounded-3xl bg-[#201c1a] p-6 text-white">
                    <p class="text-sm font-bold uppercase tracking-[0.14em] text-[#c7a06a]">Order progress</p>
                    <div class="mt-5 space-y-4 text-sm">
                        <div class="flex items-center justify-between gap-3"><span class="text-white/60">Confirmed</span><span>{{ $designerOrder->confirmed_at?->format('d M, g:i A') ?: '—' }}</span></div>
                        <div class="flex items-center justify-between gap-3"><span class="text-white/60">Processing</span><span>{{ $designerOrder->processing_at?->format('d M, g:i A') ?: '—' }}</span></div>
                        <div class="flex items-center justify-between gap-3"><span class="text-white/60">Dispatched / ready</span><span>{{ ($designerOrder->shipped_at ?? $designerOrder->ready_for_pickup_at)?->format('d M, g:i A') ?: '—' }}</span></div>
                        <div class="flex items-center justify-between gap-3"><span class="text-white/60">Delivered</span><span>{{ $designerOrder->delivered_at?->format('d M, g:i A') ?: '—' }}</span></div>
                    </div>
                </section>
            </aside>
        </div>
    </div>
</x-layouts::app>
