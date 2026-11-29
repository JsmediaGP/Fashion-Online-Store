<x-layouts::account :title="'Order '.$order->order_number">
    @if (session('status'))<div class="mb-5 rounded border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-700">{{ session('status') }}</div>@endif
    @if (session('payment_error'))<div class="mb-5 rounded border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">{{ session('payment_error') }}</div>@endif
    @error('delivery_quote')<div class="mb-5 rounded border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">{{ $message }}</div>@enderror

    <div class="mb-5 rounded-md bg-white px-5 py-5 shadow-sm sm:px-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between"><div><a href="{{ route('account.orders.index') }}" class="text-sm font-semibold text-[#0B3D2E]">My orders</a><h1 class="mt-2 text-2xl font-semibold text-[#1B1B1B]">Order {{ $order->order_number }}</h1><p class="mt-1 text-sm text-black/50">Placed {{ $order->placed_at->format('d M Y, g:i A') }}</p></div><div class="sm:text-right"><span class="inline-flex rounded-full bg-[#f4ecdf] px-3 py-1.5 text-sm font-semibold text-[#6A0D2B]">{{ $order->status->label() }}</span><p class="mt-2 text-sm text-black/50">Payment: {{ $order->payment_status->label() }}</p></div></div>
    </div>

    <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="space-y-5">
            @foreach ($order->designerOrders as $designerOrder)
                @php($hasProductReviewError = $designerOrder->items->contains(fn ($item) => $errors->has('product_rating_'.$item->id) || (int) old('review_item_id') === $item->id))
                @php($cancellationCase = $designerOrder->cancellationRequests->first())
                <details class="group overflow-hidden rounded-xl bg-white shadow-sm" @if ($loop->first || $hasProductReviewError) open @endif>
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 border-b border-black/10 px-5 py-4 transition hover:bg-asonex-ivory/60 [&::-webkit-details-marker]:hidden">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2"><h2 class="font-semibold">{{ $designerOrder->designer_brand_name }}</h2><span class="rounded-full bg-asonex-emerald/10 px-2.5 py-1 text-[0.65rem] font-bold text-asonex-emerald">{{ $designerOrder->items->count() }} {{ Str::plural('item', $designerOrder->items->count()) }}</span></div>
                            <p class="mt-1 truncate text-xs text-black/45">{{ $designerOrder->reference }} · {{ $designerOrder->fulfilment_method->label() }}</p>
                        </div>
                        <div class="flex shrink-0 items-center gap-3 text-right"><p class="text-sm font-semibold text-asonex-wine">{{ $designerOrder->status->label() }}</p><span class="flex size-8 items-center justify-center rounded-full bg-black/5 transition group-open:rotate-180"><flux:icon.chevron-down class="size-4" /></span></div>
                    </summary>
                    <div class="divide-y divide-black/10">
                        @foreach ($designerOrder->items as $item)
                            <div class="px-5 py-4">
                                <div class="flex gap-4">
                                    <div class="size-20 shrink-0 overflow-hidden rounded-lg bg-[#eee9e3]">@if ($item->image_path)<img src="{{ asset('storage/'.$item->image_path) }}" alt="{{ $item->product_name }}" class="size-full object-cover" />@endif</div>
                                    <div class="min-w-0 flex-1"><p class="font-medium">{{ $item->product_name }}</p><p class="mt-1 text-sm text-black/45">Size {{ $item->size }} · {{ $item->color_name }} · Qty {{ $item->quantity }}</p><p class="mt-2 font-semibold">₦{{ number_format($item->line_total_minor / 100, 2) }}</p></div>
                                </div>

                                @if ($designerOrder->status === \App\Enums\OrderStatus::Delivered && $item->product_id)
                                    <div class="mt-4 rounded-xl border border-black/10 bg-asonex-ivory/50 p-4">
                                        @if ($item->review)
                                            <div class="flex flex-wrap items-center justify-between gap-2"><p class="text-xs font-bold uppercase tracking-[0.12em] text-asonex-wine">Your product rating</p><p class="text-amber-600">{{ str_repeat('★', $item->review->rating) }}<span class="text-black/15">{{ str_repeat('★', 5 - $item->review->rating) }}</span></p></div>
                                            @if ($item->review->comment)<p class="mt-2 text-sm leading-6 text-black/60">{{ $item->review->comment }}</p>@endif
                                        @else
                                            <p class="text-xs font-bold uppercase tracking-[0.12em] text-asonex-wine">Rate this product</p>
                                            @error('product_rating_'.$item->id)<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
                                            @if ((int) old('review_item_id') === $item->id) @error('product_rating')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror @endif
                                            <form method="POST" action="{{ route('account.orders.product-reviews.store', [$order->order_number, $item->id]) }}" class="mt-3 space-y-3">
                                                @csrf
                                                <input type="hidden" name="review_item_id" value="{{ $item->id }}" />
                                                <fieldset><legend class="sr-only">Product rating</legend><div class="flex flex-wrap gap-2">@foreach(range(5, 1) as $rating)<label class="cursor-pointer"><input type="radio" name="product_rating" value="{{ $rating }}" class="peer sr-only" @checked((int) old('review_item_id') === $item->id && (int) old('product_rating') === $rating) required><span class="inline-flex rounded-lg border border-black/15 bg-white px-3 py-2 text-sm font-bold peer-checked:border-asonex-emerald peer-checked:bg-asonex-emerald peer-checked:text-white">{{ $rating }} ★</span></label>@endforeach</div></fieldset>
                                                <div><label for="product_review_comment_{{ $item->id }}" class="sr-only">Product review</label><textarea id="product_review_comment_{{ $item->id }}" name="comment" rows="2" maxlength="1000" placeholder="Share what you liked about this product (optional)" class="w-full rounded-lg border border-black/15 bg-white px-3 py-2.5 text-sm outline-none focus:border-asonex-emerald focus:ring-2 focus:ring-asonex-emerald/15">{{ (int) old('review_item_id') === $item->id ? old('comment') : '' }}</textarea></div>
                                                <button type="submit" class="rounded-lg bg-asonex-emerald px-4 py-2.5 text-sm font-bold text-white hover:bg-[#082F24]">Publish product rating</button>
                                            </form>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                    @if ($designerOrder->deliveryQuote)
                        @php($quote = $designerOrder->deliveryQuote)
                        <div class="border-t border-black/10 bg-[#fcf9f5] px-5 py-5">
                            <div class="flex items-start justify-between gap-4"><div><p class="text-xs font-bold uppercase tracking-[0.14em] text-[#6A0D2B]">Delivery quote</p><h3 class="mt-1 font-semibold">{{ $designerOrder->fulfilment_method->label() }}</h3></div><span class="rounded-full bg-white px-3 py-1 text-xs font-semibold text-[#0B3D2E]">{{ $quote->status->label() }}</span></div>
                            <p class="mt-3 text-sm text-black/55">{{ $quote->origin_city }}, {{ $quote->origin_state }} → {{ $quote->destination_city }}, {{ $quote->destination_state }}</p>
                            @if ($quote->status === \App\Enums\DeliveryQuoteStatus::Requested)
                                <p class="mt-3 text-sm leading-6 text-black/60">The designer is confirming the route, provider and actual cost. Payment will open after you accept the quote.</p>
                            @else
                                <div class="mt-4 grid gap-2 text-sm sm:grid-cols-2"><p><span class="text-black/45">Provider</span><br><strong>{{ $quote->provider_name }}</strong></p><p><span class="text-black/45">Estimate</span><br><strong>{{ $quote->estimated_min_days }}–{{ $quote->estimated_max_days }} days</strong></p>@if($quote->destination_terminal)<p class="sm:col-span-2"><span class="text-black/45">Collection terminal</span><br><strong>{{ $quote->destination_terminal }}</strong></p>@endif</div>
                                <div class="mt-4 space-y-2 border-t border-black/10 pt-4 text-sm"><div class="flex justify-between"><span class="text-black/50">Transport</span><span>₦{{ number_format($quote->delivery_fee_minor / 100, 2) }}</span></div><div class="flex justify-between"><span class="text-black/50">Packaging</span><span>₦{{ number_format($quote->packaging_fee_minor / 100, 2) }}</span></div><div class="flex justify-between pt-1 font-bold"><span>Total delivery</span><span>{{ $quote->formattedTotal() }}</span></div></div>
                                @if ($quote->designer_note)<p class="mt-3 text-sm leading-6 text-black/55">{{ $quote->designer_note }}</p>@endif
                                @if ($quote->status === \App\Enums\DeliveryQuoteStatus::Quoted)
                                    <p class="mt-3 text-xs text-black/45">Valid until {{ $quote->expires_at?->format('d M Y') }}</p>
                                    <form method="POST" action="{{ route('account.orders.delivery-quotes.accept', [$order->order_number, $quote->id]) }}" class="mt-4">@csrf<button type="submit" class="w-full rounded bg-[#0B3D2E] px-4 py-3 text-sm font-bold text-white hover:bg-[#082F24]">Accept delivery quote</button></form>
                                @endif
                            @endif
                        </div>
                    @endif
                    @if ($designerOrder->fulfilment)
                        @php($fulfilment = $designerOrder->fulfilment)
                        <div class="border-t border-black/10 bg-white px-5 py-5">
                            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                <div><p class="text-xs font-bold uppercase tracking-[0.14em] text-[#6A0D2B]">{{ $fulfilment->dispatched_at ? 'Shipment details' : 'Pickup handover' }}</p><h3 class="mt-1 font-semibold">{{ $fulfilment->provider_name ?: $designerOrder->fulfilment_method->label() }}</h3></div>
                                @if ($fulfilment->expected_delivery_at)<span class="rounded-full bg-[#f4ecdf] px-3 py-1 text-xs font-semibold text-[#6A0D2B]">Expected {{ $fulfilment->expected_delivery_at->format('d M Y') }}</span>@endif
                            </div>
                            @if ($fulfilment->tracking_reference || $fulfilment->waybill_number)
                                <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">@if($fulfilment->tracking_reference)<div><dt class="text-black/45">Tracking reference</dt><dd class="mt-1 font-semibold">{{ $fulfilment->tracking_reference }}</dd></div>@endif @if($fulfilment->waybill_number)<div><dt class="text-black/45">Waybill number</dt><dd class="mt-1 font-semibold">{{ $fulfilment->waybill_number }}</dd></div>@endif</dl>
                            @endif
                            @if ($fulfilment->proof_path)<a href="{{ route('fulfilments.proof', $fulfilment->id) }}" class="mt-4 inline-flex items-center gap-2 text-sm font-bold text-[#0B3D2E]"><flux:icon.document-arrow-down class="size-4" /> Download dispatch proof</a>@endif

                            @if (in_array($designerOrder->status, [\App\Enums\OrderStatus::Shipped, \App\Enums\OrderStatus::ReadyForPickup], true))
                                <div class="mt-5 rounded border border-[#0B3D2E]/15 bg-[#fcf6f8] px-4 py-4">
                                    <p class="text-xs font-bold uppercase tracking-[0.14em] text-[#0B3D2E]">Private handover code</p>
                                    <p class="mt-2 font-mono text-3xl font-bold tracking-[0.28em] text-[#1B1B1B]">{{ $fulfilment->confirmation_code }}</p>
                                    <p class="mt-2 text-xs leading-5 text-black/50">Give this code only after receiving and checking your order. You may also confirm receipt yourself below.</p>
                                </div>
                                <form method="POST" action="{{ route('account.orders.delivery-confirmation.store', [$order->order_number, $designerOrder->reference]) }}" class="mt-4">@csrf<button type="submit" class="w-full rounded bg-[#1B1B1B] px-4 py-3 text-sm font-bold text-white hover:bg-black">I have received this order</button></form>
                            @elseif ($fulfilment->confirmed_at)
                                <p class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-emerald-700"><flux:icon.check-circle class="size-5" /> Receipt confirmed {{ $fulfilment->confirmed_at->format('d M Y, g:i A') }}</p>
                            @endif
                        </div>
                    @endif
                    @if ($designerOrder->status === \App\Enums\OrderStatus::Delivered)
                        <div class="border-t border-black/10 bg-[#faf9f7] px-5 py-5">
                            @if ($designerOrder->review)
                                <p class="text-xs font-bold uppercase tracking-[0.14em] text-[#6A0D2B]">Your verified rating</p>
                                <p class="mt-2 text-xl tracking-wider text-amber-500">{{ str_repeat('★', $designerOrder->review->rating) }}<span class="text-black/15">{{ str_repeat('★', 5 - $designerOrder->review->rating) }}</span></p>
                                @if($designerOrder->review->comment)<p class="mt-3 text-sm leading-6 text-black/60">{{ $designerOrder->review->comment }}</p>@endif
                            @else
                                <p class="text-xs font-bold uppercase tracking-[0.14em] text-[#6A0D2B]">Rate {{ $designerOrder->designer_brand_name }}</p>
                                <h3 class="mt-1 font-semibold">How was your order?</h3>
                                @error('rating')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
                                <form method="POST" action="{{ route('account.orders.reviews.store', [$order->order_number, $designerOrder->reference]) }}" class="mt-4 space-y-4">@csrf
                                    <fieldset><legend class="text-sm font-semibold">Rating</legend><div class="mt-2 flex flex-wrap gap-2">@foreach(range(5, 1) as $rating)<label class="cursor-pointer"><input type="radio" name="rating" value="{{ $rating }}" class="peer sr-only" @checked((int) old('rating') === $rating) required><span class="inline-flex rounded border border-black/15 bg-white px-3 py-2 text-sm font-bold peer-checked:border-[#0B3D2E] peer-checked:bg-[#fcf6f8] peer-checked:text-[#0B3D2E]">{{ $rating }} ★</span></label>@endforeach</div></fieldset>
                                    <div><label for="review_comment_{{ $designerOrder->id }}" class="text-sm font-semibold">Review <span class="font-normal text-black/40">(optional)</span></label><textarea id="review_comment_{{ $designerOrder->id }}" name="comment" rows="3" maxlength="1000" class="mt-2 w-full rounded border border-black/20 bg-white px-3.5 py-3 text-sm outline-none focus:border-[#0B3D2E] focus:ring-2 focus:ring-[#0B3D2E]/15">{{ old('comment') }}</textarea></div>
                                    <button type="submit" class="rounded bg-[#0B3D2E] px-5 py-3 text-sm font-bold text-white hover:bg-[#082F24]">Publish verified rating</button>
                                </form>
                            @endif
                        </div>
                    @endif
                    @if ($designerOrder->fulfilment_method === \App\Enums\FulfilmentMethod::Pickup)<div class="border-t border-black/10 bg-[#faf9f7] px-5 py-4 text-sm"><strong class="block">Pickup location</strong><span class="mt-1 block text-black/55">{{ $designerOrder->pickup_address ?: 'The designer will confirm the pickup location.' }}</span></div>@endif
                    @if ($designerOrder->tracking_reference || $designerOrder->fulfilment_note || $designerOrder->cancellation_reason)
                        <div class="border-t border-black/10 bg-[#faf9f7] px-5 py-4 text-sm">
                            @if ($designerOrder->tracking_reference)<p><strong>Tracking reference:</strong> {{ $designerOrder->tracking_reference }}</p>@endif
                            @if ($designerOrder->fulfilment_note)<p class="{{ $designerOrder->tracking_reference ? 'mt-2' : '' }} text-black/60">{{ $designerOrder->fulfilment_note }}</p>@endif
                            @if ($designerOrder->cancellation_reason)<p class="text-red-700"><strong>Cancellation reason:</strong> {{ $designerOrder->cancellation_reason }}</p>@endif
                        </div>
                    @endif
                    @if($cancellationCase)
                        <div class="border-t border-black/10 bg-asonex-ivory px-5 py-5">
                            <div class="flex flex-wrap items-center justify-between gap-3"><div><p class="text-xs font-bold uppercase tracking-[0.14em] text-asonex-wine">Cancellation case</p><h3 class="mt-1 font-semibold">{{ $cancellationCase->status->label() }}</h3></div>@if($cancellationCase->formattedRefundAmount())<strong class="text-sm text-asonex-emerald">{{ $cancellationCase->formattedRefundAmount() }}</strong>@endif</div>
                            <p class="mt-3 text-sm leading-6 text-black/60">{{ $cancellationCase->reason }}</p>
                            <p class="mt-2 text-xs text-black/45">{{ $cancellationCase->eligibility->label() }}</p>
                            @if($cancellationCase->resolution_note)<p class="mt-3 rounded-lg bg-white p-3 text-sm text-black/60">{{ $cancellationCase->resolution_note }}</p>@endif
                            @if($cancellationCase->refund_reference)<p class="mt-2 text-xs font-semibold text-black/50">Refund reference: {{ $cancellationCase->refund_reference }}</p>@endif
                        </div>
                    @elseif(in_array($designerOrder->status, [\App\Enums\OrderStatus::AwaitingDeliveryQuote, \App\Enums\OrderStatus::AwaitingPayment, \App\Enums\OrderStatus::Confirmed, \App\Enums\OrderStatus::Processing], true))
                        <div class="border-t border-black/10 bg-[#faf9f7] px-5 py-5">
                            <details>
                                <summary class="cursor-pointer text-sm font-bold text-red-700">Request cancellation</summary>
                                <div class="mt-3 rounded-xl bg-white p-4 text-sm leading-6 text-black/60">
                                    @if($order->payment_status !== \App\Enums\PaymentStatus::Paid)
                                        No payment has been collected, so cancellation can complete immediately.
                                    @elseif($designerOrder->status === \App\Enums\OrderStatus::Confirmed)
                                        Production has not started. A full-refund review will be requested.
                                    @else
                                        Production has started. Operations will review completed work, committed fabric and the eligible refund amount.
                                    @endif
                                </div>
                                @error('cancellation')<p class="mt-3 text-sm font-semibold text-red-600">{{ $message }}</p>@enderror
                                <form method="POST" action="{{ route('account.orders.cancellation-requests.store', [$order->order_number, $designerOrder->reference]) }}" class="mt-4 space-y-3">
                                    @csrf
                                    <label for="cancellation_reason_{{ $designerOrder->id }}" class="text-sm font-semibold">Why are you cancelling?</label>
                                    <textarea id="cancellation_reason_{{ $designerOrder->id }}" name="reason" rows="4" minlength="20" maxlength="1000" required class="w-full rounded-xl border-black/15 text-sm" placeholder="Explain the reason clearly so the designer and support team can review it.">{{ old('reason') }}</textarea>
                                    @error('reason')<p class="text-sm font-semibold text-red-600">{{ $message }}</p>@enderror
                                    <button class="rounded-xl border border-red-300 px-4 py-3 text-sm font-bold text-red-700">Submit cancellation request</button>
                                </form>
                            </details>
                        </div>
                    @endif
                </details>
            @endforeach
        </div>

        <aside class="rounded-md bg-white shadow-sm lg:sticky lg:top-36">
            @if ($order->status === \App\Enums\OrderStatus::AwaitingDeliveryQuote)
                <div class="border-b border-amber-200 bg-amber-50 px-5 py-5"><p class="text-sm font-bold uppercase tracking-wide text-amber-900">Delivery quote required</p><p class="mt-2 text-sm leading-6 text-amber-800">Review and accept each designer's delivery quote before payment becomes available.</p></div>
            @elseif ($order->payment_status !== \App\Enums\PaymentStatus::Paid && $order->status === \App\Enums\OrderStatus::AwaitingPayment)
                <div class="border-b border-black/10 bg-[#fcf6f8] px-5 py-5">
                    <p class="text-sm font-bold uppercase tracking-wide text-[#0B3D2E]">Payment required</p>
                    <p class="mt-2 text-sm leading-6 text-black/60">Pay securely through Paystack before the designers begin fulfilment.</p>
                    <form method="POST" action="{{ route('account.orders.payment.store', $order->order_number) }}" class="mt-4 space-y-4">
                        @csrf
                        <div>
                            <label for="payment_email" class="block text-sm font-semibold text-[#1B1B1B]">Payment email</label>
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
                                    'mt-2 block w-full rounded border bg-white px-3.5 py-3 text-base text-[#1B1B1B] outline-none transition placeholder:text-black/35 focus:ring-2',
                                    'border-red-400 focus:border-red-500 focus:ring-red-100' => $errors->has('payment_email'),
                                    'border-black/20 focus:border-[#0B3D2E] focus:ring-[#0B3D2E]/15' => ! $errors->has('payment_email'),
                                ])
                                placeholder="you@gmail.com"
                                required
                            />
                            @error('payment_email')<p id="payment-email-error" class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <button type="submit" class="w-full rounded bg-[#0B3D2E] px-5 py-3.5 text-sm font-bold uppercase text-white transition hover:bg-[#082F24]">
                            {{ $order->latestPayment?->authorization_url ? 'Continue payment' : 'Pay '.$order->formattedTotal() }}
                        </button>
                    </form>
                    @error('payment')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                    @if ($order->latestPayment?->authorization_url)
                        <div class="mt-4 border-t border-[#0B3D2E]/15 pt-4 text-center">
                            <p class="text-sm leading-5 text-black/55">Already completed checkout?</p>
                            <form method="POST" action="{{ route('account.orders.payment.verify', $order->order_number) }}" class="mt-2">
                                @csrf
                                <button type="submit" class="w-full rounded border border-[#0B3D2E]/25 bg-white px-4 py-3 text-sm font-semibold text-[#0B3D2E] transition hover:border-[#0B3D2E]/45 hover:bg-[#fff9fb]">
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
            <div class="space-y-4 px-5 py-5 text-sm"><div class="flex justify-between gap-3"><span class="text-black/50">Items subtotal</span><span class="font-semibold">₦{{ number_format($order->subtotal_minor / 100, 2) }}</span></div><div class="flex justify-between gap-3"><span class="text-black/50">Delivery</span><span class="text-right font-semibold">{{ $order->status === \App\Enums\OrderStatus::AwaitingDeliveryQuote ? 'Pending quote' : '₦'.number_format($order->delivery_fee_minor / 100, 2) }}</span></div><div class="flex justify-between gap-3 border-t border-black/10 pt-4"><span class="font-semibold">Total</span><span class="text-lg font-bold">{{ $order->formattedTotal() }}</span></div></div>
            <div class="border-t border-black/10 px-5 py-5 text-sm"><h3 class="font-semibold">Contact</h3><p class="mt-2 text-black/55">{{ $order->contact_name }}<br>{{ $order->contact_phone }}<br>{{ $order->contact_email }}</p>@if ($order->address_line_one)<h3 class="mt-5 font-semibold">Delivery address</h3><p class="mt-2 text-black/55">{{ $order->address_line_one }}@if($order->address_line_two), {{ $order->address_line_two }}@endif<br>{{ $order->city }}, {{ $order->state }}</p>@endif</div>
        </aside>
    </div>
</x-layouts::account>
