<x-layouts::account :title="'Order '.$order->order_number">
    @if (session('status'))<div class="mb-5 rounded border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-700">{{ session('status') }}</div>@endif
    @if (session('payment_error'))<div class="mb-5 rounded border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">{{ session('payment_error') }}</div>@endif

    <div class="mb-5 rounded-md bg-white px-5 py-5 shadow-sm sm:px-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between"><div><a href="{{ route('account.orders.index') }}" class="text-sm font-semibold text-[#70263d]">My orders</a><h1 class="mt-2 text-2xl font-semibold text-[#211c19]">Order {{ $order->order_number }}</h1><p class="mt-1 text-sm text-black/50">Placed {{ $order->placed_at->format('d M Y, g:i A') }}</p></div><div class="sm:text-right"><span class="inline-flex rounded-full bg-[#f4ecdf] px-3 py-1.5 text-sm font-semibold text-[#8b5e3c]">{{ $order->status->label() }}</span><p class="mt-2 text-sm text-black/50">Payment: {{ $order->payment_status->label() }}</p></div></div>
    </div>

    <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="space-y-5">
            @foreach ($order->designerOrders as $designerOrder)
                <section class="overflow-hidden rounded-md bg-white shadow-sm">
                    <div class="flex items-center justify-between border-b border-black/10 px-5 py-4"><div><h2 class="font-semibold">{{ $designerOrder->designer_brand_name }}</h2><p class="mt-1 text-xs text-black/45">{{ $designerOrder->reference }}</p></div><div class="text-right"><p class="text-sm font-semibold text-[#8b5e3c]">{{ $designerOrder->status->label() }}</p><p class="mt-1 text-xs text-black/45">{{ $designerOrder->fulfilment_method->label() }}</p></div></div>
                    <div class="divide-y divide-black/10">
                        @foreach ($designerOrder->items as $item)
                            <div class="flex gap-4 px-5 py-4"><div class="size-20 shrink-0 overflow-hidden rounded bg-[#eee9e3]">@if ($item->image_path)<img src="{{ asset('storage/'.$item->image_path) }}" alt="{{ $item->product_name }}" class="size-full object-cover" />@endif</div><div class="min-w-0 flex-1"><p class="font-medium">{{ $item->product_name }}</p><p class="mt-1 text-sm text-black/45">Size {{ $item->size }} · {{ $item->color_name }} · Qty {{ $item->quantity }}</p><p class="mt-2 font-semibold">₦{{ number_format($item->line_total_minor / 100, 2) }}</p></div></div>
                        @endforeach
                    </div>
                    @if ($designerOrder->fulfilment_method === \App\Enums\FulfilmentMethod::Pickup)<div class="border-t border-black/10 bg-[#faf9f7] px-5 py-4 text-sm"><strong class="block">Pickup location</strong><span class="mt-1 block text-black/55">{{ $designerOrder->pickup_address ?: 'The designer will confirm the pickup location.' }}</span></div>@endif
                    @if ($designerOrder->tracking_reference || $designerOrder->fulfilment_note || $designerOrder->cancellation_reason)
                        <div class="border-t border-black/10 bg-[#faf9f7] px-5 py-4 text-sm">
                            @if ($designerOrder->tracking_reference)<p><strong>Tracking reference:</strong> {{ $designerOrder->tracking_reference }}</p>@endif
                            @if ($designerOrder->fulfilment_note)<p class="{{ $designerOrder->tracking_reference ? 'mt-2' : '' }} text-black/60">{{ $designerOrder->fulfilment_note }}</p>@endif
                            @if ($designerOrder->cancellation_reason)<p class="text-red-700"><strong>Cancellation reason:</strong> {{ $designerOrder->cancellation_reason }}</p>@endif
                        </div>
                    @endif
                </section>
            @endforeach
        </div>

        <aside class="rounded-md bg-white shadow-sm lg:sticky lg:top-36">
            @if ($order->payment_status !== \App\Enums\PaymentStatus::Paid && $order->status === \App\Enums\OrderStatus::AwaitingPayment)
                <div class="border-b border-black/10 bg-[#fcf6f8] px-5 py-5">
                    <p class="text-sm font-bold uppercase tracking-wide text-[#70263d]">Payment required</p>
                    <p class="mt-2 text-sm leading-6 text-black/60">Pay securely through Paystack before the designers begin fulfilment.</p>
                    <form method="POST" action="{{ route('account.orders.payment.store', $order->order_number) }}" class="mt-4 space-y-4">
                        @csrf
                        <div>
                            <label for="payment_email" class="block text-sm font-semibold text-[#211c19]">Payment email</label>
                            <p id="payment-email-help" class="mt-1 text-sm leading-5 text-black/55">Use a real email address for your Paystack receipt.</p>
                            <input
                                id="payment_email"
                                name="payment_email"
                                type="email"
                                value="{{ old('payment_email', $paymentEmail) }}"
                                autocomplete="email"
                                inputmode="email"
                                aria-describedby="payment-email-help{{ $errors->has('payment_email') ? ' payment-email-error' : '' }}"
                                @class([
                                    'mt-2 block w-full rounded border bg-white px-3.5 py-3 text-base text-[#211c19] outline-none transition placeholder:text-black/35 focus:ring-2',
                                    'border-red-400 focus:border-red-500 focus:ring-red-100' => $errors->has('payment_email'),
                                    'border-black/20 focus:border-[#70263d] focus:ring-[#70263d]/15' => ! $errors->has('payment_email'),
                                ])
                                placeholder="you@gmail.com"
                                required
                            />
                            @error('payment_email')<p id="payment-email-error" class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <button type="submit" class="w-full rounded bg-[#70263d] px-5 py-3.5 text-sm font-bold uppercase text-white transition hover:bg-[#5d1f34]">
                            {{ $order->latestPayment?->authorization_url ? 'Continue payment' : 'Pay '.$order->formattedTotal() }}
                        </button>
                    </form>
                    @error('payment')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                    @if ($order->latestPayment?->authorization_url)
                        <div class="mt-4 border-t border-[#70263d]/15 pt-4 text-center">
                            <p class="text-sm leading-5 text-black/55">Already completed checkout?</p>
                            <form method="POST" action="{{ route('account.orders.payment.verify', $order->order_number) }}" class="mt-2">
                                @csrf
                                <button type="submit" class="w-full rounded border border-[#70263d]/25 bg-white px-4 py-3 text-sm font-semibold text-[#70263d] transition hover:border-[#70263d]/45 hover:bg-[#fff9fb]">
                                    Verify my payment
                                </button>
                            </form>
                        </div>
                    @endif
                    <p class="mt-3 text-center text-xs leading-5 text-black/45">You will be redirected to Paystack’s secure checkout.</p>
                </div>
            @elseif ($order->payment_status === \App\Enums\PaymentStatus::Paid)
                <div class="border-b border-emerald-200 bg-emerald-50 px-5 py-4 text-sm font-semibold text-emerald-800">Payment confirmed</div>
            @endif
            <div class="border-b border-black/10 px-5 py-4"><h2 class="font-semibold uppercase">Order summary</h2></div>
            <div class="space-y-4 px-5 py-5 text-sm"><div class="flex justify-between gap-3"><span class="text-black/50">Items subtotal</span><span class="font-semibold">₦{{ number_format($order->subtotal_minor / 100, 2) }}</span></div><div class="flex justify-between gap-3"><span class="text-black/50">Delivery</span><span class="text-right text-black/50">Pending confirmation</span></div><div class="flex justify-between gap-3 border-t border-black/10 pt-4"><span class="font-semibold">Total so far</span><span class="text-lg font-bold">{{ $order->formattedTotal() }}</span></div></div>
            <div class="border-t border-black/10 px-5 py-5 text-sm"><h3 class="font-semibold">Contact</h3><p class="mt-2 text-black/55">{{ $order->contact_name }}<br>{{ $order->contact_phone }}<br>{{ $order->contact_email }}</p>@if ($order->address_line_one)<h3 class="mt-5 font-semibold">Delivery address</h3><p class="mt-2 text-black/55">{{ $order->address_line_one }}@if($order->address_line_two), {{ $order->address_line_two }}@endif<br>{{ $order->city }}, {{ $order->state }}</p>@endif</div>
        </aside>
    </div>
</x-layouts::account>
