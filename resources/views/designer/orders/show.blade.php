<x-layouts::app :title="__('Order :reference', ['reference' => $designerOrder->reference])">
    <div class="mx-auto w-full max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:py-10">
        @if (session('status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-200">{{ session('status') }}</div>
        @endif
        @error('cancellation')<div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">{{ $message }}</div>@enderror

        <header class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <a href="{{ route('designer.orders.index') }}" class="text-sm font-semibold text-[#0B3D2E]">All orders</a>
                <h1 class="mt-3 font-display text-3xl font-semibold tracking-tight text-zinc-950 sm:text-4xl dark:text-white">{{ $designerOrder->reference }}</h1>
                <p class="mt-2 text-sm text-zinc-500">Marketplace order {{ $designerOrder->order->order_number }} · {{ $designerOrder->order->placed_at->format('d M Y, g:i A') }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-full bg-[#f2ece4] px-3 py-1.5 text-sm font-semibold text-[#675345]">{{ $designerOrder->status->label() }}</span>
                <span class="rounded-full px-3 py-1.5 text-sm font-semibold {{ $designerOrder->order->payment_status === \App\Enums\PaymentStatus::Paid ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-900' }}">Payment {{ strtolower($designerOrder->order->payment_status->label()) }}</span>
            </div>
        </header>

        @if($designerOrder->cancellationRequests->isNotEmpty())
            @php($cancellationCase = $designerOrder->cancellationRequests->first())
            <section class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-amber-950">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between"><div><p class="text-xs font-extrabold uppercase tracking-[0.14em]">Cancellation case</p><h2 class="mt-1 font-display text-xl font-semibold">{{ $cancellationCase->status->label() }}</h2></div>@if($cancellationCase->formattedRefundAmount())<strong>{{ $cancellationCase->formattedRefundAmount() }}</strong>@endif</div>
                <p class="mt-3 text-sm leading-6">{{ $cancellationCase->reason }}</p>
                <p class="mt-2 text-xs font-semibold">{{ $cancellationCase->eligibility->label() }}</p>
                @if($cancellationCase->resolution_note)<p class="mt-3 rounded-xl bg-white/70 p-3 text-sm">{{ $cancellationCase->resolution_note }}</p>@endif
            </section>
        @endif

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
                        @if ($designerOrder->fulfilment_method->requiresQuote())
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

                    @if ($designerOrder->status === \App\Enums\OrderStatus::AwaitingDeliveryQuote)
                        <div class="mt-5 rounded-xl bg-[#fcf6f8] p-4 text-sm leading-6 text-[#0B3D2E] dark:bg-[#0B3D2E]/20 dark:text-[#f2c8d5]">
                            Confirm the actual route and cost. The customer cannot pay until they accept this quote.
                        </div>
                        @error('delivery_quote')<p class="mt-4 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700 dark:bg-red-950/40 dark:text-red-200">{{ $message }}</p>@enderror
                        <form method="POST" action="{{ route('designer.orders.delivery-quote.update', $designerOrder->reference) }}" class="mt-5 space-y-4">
                            @csrf
                            @method('PATCH')
                            <div>
                                <label for="provider_name" class="text-sm font-semibold text-zinc-900 dark:text-white">Rider, park or logistics provider</label>
                                <input id="provider_name" name="provider_name" value="{{ old('provider_name', $designerOrder->deliveryQuote?->provider_name) }}" required class="mt-2 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-3 text-sm dark:border-zinc-600 dark:bg-zinc-800 dark:text-white" placeholder="e.g. GIGL or Ife Central Park" />
                                @error('provider_name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="service_name" class="text-sm font-semibold text-zinc-900 dark:text-white">Service description <span class="font-normal text-zinc-400">(optional)</span></label>
                                <input id="service_name" name="service_name" value="{{ old('service_name', $designerOrder->deliveryQuote?->service_name) }}" class="mt-2 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-3 text-sm dark:border-zinc-600 dark:bg-zinc-800 dark:text-white" placeholder="Doorstep, terminal pickup or local rider" />
                            </div>
                            @if ($designerOrder->fulfilment_method === \App\Enums\FulfilmentMethod::TerminalDelivery)
                                <div class="grid gap-4">
                                    <div><label for="origin_terminal" class="text-sm font-semibold text-zinc-900 dark:text-white">Departure terminal</label><input id="origin_terminal" name="origin_terminal" value="{{ old('origin_terminal', $designerOrder->deliveryQuote?->origin_terminal) }}" class="mt-2 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-3 text-sm dark:border-zinc-600 dark:bg-zinc-800 dark:text-white" /></div>
                                    <div><label for="destination_terminal" class="text-sm font-semibold text-zinc-900 dark:text-white">Customer collection terminal</label><input id="destination_terminal" name="destination_terminal" value="{{ old('destination_terminal', $designerOrder->deliveryQuote?->destination_terminal) }}" required class="mt-2 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-3 text-sm dark:border-zinc-600 dark:bg-zinc-800 dark:text-white" />@error('destination_terminal')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror</div>
                                </div>
                            @endif
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div><label for="delivery_fee" class="text-sm font-semibold text-zinc-900 dark:text-white">Delivery fee (₦)</label><input id="delivery_fee" name="delivery_fee" type="number" min="0" step="0.01" value="{{ old('delivery_fee', $designerOrder->deliveryQuote?->delivery_fee_minor ? number_format($designerOrder->deliveryQuote->delivery_fee_minor / 100, 2, '.', '') : '') }}" required class="mt-2 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-3 text-sm dark:border-zinc-600 dark:bg-zinc-800 dark:text-white" />@error('delivery_fee')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror</div>
                                <div><label for="packaging_fee" class="text-sm font-semibold text-zinc-900 dark:text-white">Packaging fee (₦)</label><input id="packaging_fee" name="packaging_fee" type="number" min="0" step="0.01" value="{{ old('packaging_fee', $designerOrder->deliveryQuote?->packaging_fee_minor ? number_format($designerOrder->deliveryQuote->packaging_fee_minor / 100, 2, '.', '') : '0.00') }}" class="mt-2 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-3 text-sm dark:border-zinc-600 dark:bg-zinc-800 dark:text-white" /></div>
                            </div>
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div><label for="estimated_min_days" class="text-sm font-semibold text-zinc-900 dark:text-white">Minimum days</label><input id="estimated_min_days" name="estimated_min_days" type="number" min="0" max="90" value="{{ old('estimated_min_days', $designerOrder->deliveryQuote?->estimated_min_days) }}" required class="mt-2 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-3 text-sm dark:border-zinc-600 dark:bg-zinc-800 dark:text-white" /></div>
                                <div><label for="estimated_max_days" class="text-sm font-semibold text-zinc-900 dark:text-white">Maximum days</label><input id="estimated_max_days" name="estimated_max_days" type="number" min="0" max="90" value="{{ old('estimated_max_days', $designerOrder->deliveryQuote?->estimated_max_days) }}" required class="mt-2 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-3 text-sm dark:border-zinc-600 dark:bg-zinc-800 dark:text-white" /></div>
                            </div>
                            <div><label for="expires_at" class="text-sm font-semibold text-zinc-900 dark:text-white">Quote valid until</label><input id="expires_at" name="expires_at" type="date" value="{{ old('expires_at', $designerOrder->deliveryQuote?->expires_at?->format('Y-m-d') ?? now()->addDays(3)->format('Y-m-d')) }}" required class="mt-2 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-3 text-sm dark:border-zinc-600 dark:bg-zinc-800 dark:text-white" />@error('expires_at')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror</div>
                            <div><label for="designer_note" class="text-sm font-semibold text-zinc-900 dark:text-white">Customer note <span class="font-normal text-zinc-400">(optional)</span></label><textarea id="designer_note" name="designer_note" rows="3" class="mt-2 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-3 text-sm dark:border-zinc-600 dark:bg-zinc-800 dark:text-white">{{ old('designer_note', $designerOrder->deliveryQuote?->designer_note) }}</textarea></div>
                            <button type="submit" class="w-full rounded-xl bg-[#0B3D2E] px-4 py-3 text-sm font-bold text-white transition hover:bg-[#082F24]">Send delivery quote</button>
                        </form>
                    @elseif ($designerOrder->status === \App\Enums\OrderStatus::AwaitingPayment)
                        <div class="mt-5 rounded-xl bg-amber-50 p-4 text-sm leading-6 text-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                            Payment has not been confirmed. You can review this order now, but fulfilment actions remain locked.
                        </div>
                    @elseif ($designerOrder->status === \App\Enums\OrderStatus::Processing && $designerOrder->fulfilment_method->requiresQuote())
                        <div class="mt-5 rounded-xl bg-[#fcf6f8] p-4 text-sm leading-6 text-[#0B3D2E] dark:bg-[#0B3D2E]/20 dark:text-[#f2c8d5]">Record the actual dispatch information and upload the waybill or handover evidence. The customer will receive a private six-digit confirmation code.</div>
                        @error('dispatch')<p class="mt-4 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700 dark:bg-red-950/40 dark:text-red-200">{{ $message }}</p>@enderror
                        <form method="POST" action="{{ route('designer.orders.dispatch.store', $designerOrder->reference) }}" enctype="multipart/form-data" class="mt-5 space-y-4">@csrf
                            <div><label for="dispatch_provider" class="text-sm font-semibold text-zinc-900 dark:text-white">Rider, park or logistics provider</label><input id="dispatch_provider" name="provider_name" value="{{ old('provider_name', $designerOrder->deliveryQuote?->provider_name) }}" required class="mt-2 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-3 text-sm dark:border-zinc-600 dark:bg-zinc-800 dark:text-white" />@error('provider_name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror</div>
                            <div><label for="dispatch_service" class="text-sm font-semibold text-zinc-900 dark:text-white">Service description <span class="font-normal text-zinc-400">(optional)</span></label><input id="dispatch_service" name="service_name" value="{{ old('service_name', $designerOrder->deliveryQuote?->service_name) }}" class="mt-2 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-3 text-sm dark:border-zinc-600 dark:bg-zinc-800 dark:text-white" /></div>
                            <div class="grid gap-4 sm:grid-cols-2"><div><label for="dispatch_tracking" class="text-sm font-semibold text-zinc-900 dark:text-white">Tracking reference</label><input id="dispatch_tracking" name="tracking_reference" value="{{ old('tracking_reference') }}" class="mt-2 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-3 text-sm dark:border-zinc-600 dark:bg-zinc-800 dark:text-white" />@error('tracking_reference')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror</div><div><label for="dispatch_waybill" class="text-sm font-semibold text-zinc-900 dark:text-white">Waybill number</label><input id="dispatch_waybill" name="waybill_number" value="{{ old('waybill_number') }}" class="mt-2 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-3 text-sm dark:border-zinc-600 dark:bg-zinc-800 dark:text-white" /></div></div>
                            <div><label for="expected_delivery_at" class="text-sm font-semibold text-zinc-900 dark:text-white">Expected delivery date</label><input id="expected_delivery_at" name="expected_delivery_at" type="date" min="{{ now()->toDateString() }}" value="{{ old('expected_delivery_at') }}" required class="mt-2 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-3 text-sm dark:border-zinc-600 dark:bg-zinc-800 dark:text-white" />@error('expected_delivery_at')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror</div>
                            <div><label for="dispatch_proof" class="text-sm font-semibold text-zinc-900 dark:text-white">Dispatch or waybill proof</label><input id="dispatch_proof" name="dispatch_proof" type="file" accept="image/jpeg,image/png,image/webp,application/pdf" required class="mt-2 block w-full rounded-xl border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-600 dark:bg-zinc-800 dark:text-white" /><p class="mt-1 text-xs text-zinc-500">JPG, PNG, WebP or PDF. Maximum 5 MB. Stored privately.</p>@error('dispatch_proof')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror</div>
                            <div><label for="dispatch_note" class="text-sm font-semibold text-zinc-900 dark:text-white">Customer update <span class="font-normal text-zinc-400">(optional)</span></label><textarea id="dispatch_note" name="fulfilment_note" rows="3" class="mt-2 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-3 text-sm dark:border-zinc-600 dark:bg-zinc-800 dark:text-white">{{ old('fulfilment_note') }}</textarea></div>
                            <button type="submit" class="w-full rounded-xl bg-[#0B3D2E] px-4 py-3 text-sm font-bold text-white transition hover:bg-[#082F24]">Record dispatch and notify customer</button>
                        </form>
                        <details class="mt-5 border-t border-zinc-200 pt-5 dark:border-zinc-700"><summary class="cursor-pointer text-sm font-semibold text-red-600">Cancel this order</summary><form method="POST" action="{{ route('designer.orders.status.update', $designerOrder->reference) }}" class="mt-4 space-y-3">@csrf @method('PATCH')<input type="hidden" name="status" value="cancelled"><textarea name="cancellation_reason" rows="3" required class="w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-3 text-sm dark:border-zinc-600 dark:bg-zinc-800 dark:text-white" placeholder="Explain the cancellation to the customer."></textarea><p class="text-xs leading-5 text-zinc-500">Cancelling a paid order creates a full-refund obligation for operations to complete.</p><button type="submit" class="rounded-xl border border-red-300 px-4 py-2.5 text-sm font-bold text-red-700">Cancel and request refund</button></form></details>
                    @elseif (in_array($designerOrder->status, [\App\Enums\OrderStatus::Shipped, \App\Enums\OrderStatus::ReadyForPickup], true))
                        @if ($designerOrder->fulfilment)
                            <div class="mt-5 space-y-3 rounded-xl bg-zinc-50 p-4 text-sm dark:bg-zinc-800">
                                @if($designerOrder->fulfilment->provider_name)<p><span class="text-zinc-500">Provider:</span> <strong>{{ $designerOrder->fulfilment->provider_name }}</strong></p>@endif
                                @if($designerOrder->fulfilment->tracking_reference)<p><span class="text-zinc-500">Tracking:</span> <strong>{{ $designerOrder->fulfilment->tracking_reference }}</strong></p>@endif
                                @if($designerOrder->fulfilment->waybill_number)<p><span class="text-zinc-500">Waybill:</span> <strong>{{ $designerOrder->fulfilment->waybill_number }}</strong></p>@endif
                                @if($designerOrder->fulfilment->proof_path)<a href="{{ route('fulfilments.proof', $designerOrder->fulfilment->id) }}" class="inline-flex font-bold text-[#0B3D2E] dark:text-[#f2c8d5]">Download dispatch proof</a>@endif
                            </div>
                        @endif
                        <div class="mt-5 rounded-xl bg-emerald-50 p-4 text-sm leading-6 text-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-200">At handover, ask the customer for the private six-digit code shown in their account. Do not ask for it before they receive the order.</div>
                        <form method="POST" action="{{ route('designer.orders.delivery-confirmation.store', $designerOrder->reference) }}" class="mt-5 space-y-4">@csrf<div><label for="confirmation_code" class="text-sm font-semibold text-zinc-900 dark:text-white">Customer handover code</label><input id="confirmation_code" name="confirmation_code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required class="mt-2 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-3 font-mono text-xl tracking-[0.25em] dark:border-zinc-600 dark:bg-zinc-800 dark:text-white" />@error('confirmation_code')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror</div><button type="submit" class="w-full rounded-xl bg-[#0B3D2E] px-4 py-3 text-sm font-bold text-white">Confirm handover</button></form>
                    @elseif ($availableTransitions === [])
                        <div class="mt-5 rounded-xl bg-zinc-100 p-4 text-sm leading-6 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">
                            This order has reached its final status. No further action is required.
                        </div>
                        @if ($designerOrder->review)<div class="mt-5 border-t border-zinc-200 pt-5 dark:border-zinc-700"><p class="text-xs font-bold uppercase tracking-[0.14em] text-[#6A0D2B]">Verified customer rating</p><p class="mt-2 text-xl text-amber-500">{{ str_repeat('★', $designerOrder->review->rating) }}<span class="text-zinc-200 dark:text-zinc-700">{{ str_repeat('★', 5 - $designerOrder->review->rating) }}</span></p>@if($designerOrder->review->comment)<p class="mt-3 text-sm leading-6 text-zinc-600 dark:text-zinc-300">{{ $designerOrder->review->comment }}</p>@endif</div>@endif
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
                                            <input id="tracking_reference" name="tracking_reference" value="{{ old('tracking_reference') }}" class="mt-2 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-3 text-sm text-zinc-950 focus:border-[#0B3D2E] focus:ring-[#0B3D2E] dark:border-zinc-600 dark:bg-zinc-800 dark:text-white" />
                                            @error('tracking_reference')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                                        </div>
                                    @endif

                                    @if (in_array($nextStatus, [\App\Enums\OrderStatus::Shipped, \App\Enums\OrderStatus::ReadyForPickup], true))
                                        <div>
                                            <label for="fulfilment_note" class="text-sm font-semibold text-zinc-900 dark:text-white">Customer update <span class="font-normal text-zinc-400">(optional)</span></label>
                                            <textarea id="fulfilment_note" name="fulfilment_note" rows="3" class="mt-2 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-3 text-sm text-zinc-950 focus:border-[#0B3D2E] focus:ring-[#0B3D2E] dark:border-zinc-600 dark:bg-zinc-800 dark:text-white">{{ old('fulfilment_note') }}</textarea>
                                            @error('fulfilment_note')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                                        </div>
                                    @endif

                                    <button type="submit" class="w-full rounded-xl bg-[#0B3D2E] px-4 py-3 text-sm font-bold text-white transition hover:bg-[#082F24]">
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
                                    <p class="text-xs leading-5 text-zinc-500">Cancelling a paid order creates a full-refund obligation for operations to complete.</p>
                                    <button type="submit" class="w-full rounded-xl border border-red-300 px-4 py-3 text-sm font-bold text-red-700 transition hover:bg-red-50 dark:border-red-800 dark:text-red-300 dark:hover:bg-red-950/30">Cancel and request refund</button>
                                </form>
                            </details>
                        @endif
                    @endif
                </section>

                <section class="rounded-3xl bg-[#1B1B1B] p-6 text-white">
                    <p class="text-sm font-bold uppercase tracking-[0.14em] text-[#D4AF37]">Order progress</p>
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
