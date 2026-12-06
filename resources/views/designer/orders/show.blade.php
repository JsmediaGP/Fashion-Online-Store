<x-layouts::app :title="__('Order :reference', ['reference' => $designerOrder->reference])">
    <div class="designer-page">
        @if (session('status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-200">{{ session('status') }}</div>
        @endif
        @error('cancellation')<div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">{{ $message }}</div>@enderror

        <header class="designer-page-header">
            <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
                <div class="min-w-0">
                    <a href="{{ route('designer.orders.index') }}" class="designer-back-link" wire:navigate><flux:icon.arrow-left class="size-4" /> All orders</a>
                    <h1 class="designer-page-title break-words !text-2xl sm:!text-3xl">{{ $designerOrder->reference }}</h1>
                    <p class="designer-page-copy">Marketplace order {{ $designerOrder->order->order_number }} · {{ $designerOrder->order->placed_at->format('d M Y, g:i A') }}</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="designer-pill">{{ $designerOrder->status->label() }}</span>
                    <span class="rounded-full px-3 py-1.5 text-xs font-bold {{ $designerOrder->order->payment_status === \App\Enums\PaymentStatus::Paid ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-900' }}">Payment {{ strtolower($designerOrder->order->payment_status->label()) }}</span>
                </div>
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

        <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_22rem]">
            <div class="space-y-6">
                <section class="overflow-hidden designer-panel">
                    <div class="designer-panel-header">
                        <h2 class="designer-section-title">Items</h2>
                    </div>
                    <div class="divide-y divide-asonex-gold/15">
                        @foreach ($designerOrder->items as $item)
                            <div class="flex gap-4 px-6 py-5">
                                <div class="size-20 shrink-0 overflow-hidden rounded-xl bg-zinc-100 dark:bg-zinc-800">
                                    @if ($item->image_path)<img src="{{ asset('storage/'.$item->image_path) }}" alt="{{ $item->product_name }}" class="size-full object-cover" />@endif
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="font-semibold text-asonex-charcoal dark:text-white">{{ $item->product_name }}</p>
                                    <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Size {{ $item->size }} · {{ $item->color_name }} · Qty {{ $item->quantity }}</p>
                                    <p class="mt-2 font-semibold text-asonex-charcoal dark:text-white">₦{{ number_format($item->line_total_minor / 100, 2) }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="flex items-center justify-between border-t border-asonex-gold/15 bg-asonex-ivory/60 px-6 py-5 dark:bg-white/5">
                        <span class="font-medium text-zinc-600 dark:text-zinc-300">Your order total</span>
                        <span class="text-xl font-bold text-asonex-charcoal dark:text-white">{{ $designerOrder->formattedTotal() }}</span>
                    </div>
                </section>

                <section class="grid gap-6 sm:grid-cols-2">
                    <div class="designer-panel p-6">
                        <h2 class="designer-section-title">Customer</h2>
                        <div class="mt-4 space-y-2 text-sm leading-6 text-zinc-600 dark:text-zinc-300">
                            <p class="font-semibold text-asonex-charcoal dark:text-white">{{ $designerOrder->order->contact_name }}</p>
                            <p>{{ $designerOrder->order->contact_phone }}</p>
                            <p class="break-all">{{ $designerOrder->order->contact_email }}</p>
                        </div>
                        @if ($designerOrder->order->customer_note)
                            <div class="mt-5 border-t border-asonex-gold/15 pt-4">
                                <p class="text-sm font-semibold text-asonex-charcoal dark:text-white">Customer note</p>
                                <p class="mt-2 text-sm leading-6 text-zinc-500 dark:text-zinc-400">{{ $designerOrder->order->customer_note }}</p>
                            </div>
                        @endif
                    </div>

                    <div class="designer-panel p-6">
                        <h2 class="designer-section-title">{{ $designerOrder->fulfilment_method->label() }}</h2>
                        @if ($designerOrder->fulfilment_method->requiresQuote())
                            <p class="mt-4 text-sm leading-6 text-zinc-600 dark:text-zinc-300">{{ $designerOrder->order->address_line_one }}@if ($designerOrder->order->address_line_two), {{ $designerOrder->order->address_line_two }}@endif<br>{{ $designerOrder->order->city }}, {{ $designerOrder->order->state }}</p>
                            @if ($designerOrder->order->delivery_instructions)<p class="mt-4 text-sm leading-6 text-zinc-500 dark:text-zinc-400">{{ $designerOrder->order->delivery_instructions }}</p>@endif
                        @else
                            <p class="mt-4 text-sm leading-6 text-zinc-600 dark:text-zinc-300">The customer will collect from:<br><strong>{{ $designerOrder->pickup_address ?: 'Your confirmed pickup location' }}</strong></p>
                        @endif
                        @if ($designerOrder->tracking_reference)<p class="mt-4 text-sm"><span class="text-zinc-500 dark:text-zinc-400">Tracking:</span> <strong class="text-asonex-charcoal dark:text-white">{{ $designerOrder->tracking_reference }}</strong></p>@endif
                    </div>
                </section>
            </div>

            <aside class="space-y-6 xl:sticky xl:top-8">
                <section class="designer-panel p-6">
                    <h2 class="designer-section-title">Fulfilment action</h2>

                    @if ($designerOrder->cancellationRequests->contains('status', \App\Enums\CancellationRequestStatus::PendingReview))
                        <div class="mt-5 designer-notice">
                            A cancellation request is under review. You can continue this order once a decision is made.
                        </div>
                    @elseif ($designerOrder->status === \App\Enums\OrderStatus::AwaitingDeliveryQuote)
                        <div class="mt-5 designer-notice">
                            Confirm the actual route and cost. The customer cannot pay until they accept this quote.
                        </div>
                        @error('delivery_quote')<p class="mt-4 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700 dark:bg-red-950/40 dark:text-red-200">{{ $message }}</p>@enderror
                        <form method="POST" action="{{ route('designer.orders.delivery-quote.update', $designerOrder->reference) }}" class="mt-5 space-y-4">
                            @csrf
                            @method('PATCH')
                            <div>
                                <label for="provider_name" class="designer-label">Rider, park or logistics provider</label>
                                <input id="provider_name" name="provider_name" value="{{ old('provider_name', $designerOrder->deliveryQuote?->provider_name) }}" required class="mt-2 designer-input" placeholder="e.g. GIGL or Ife Central Park" />
                                @error('provider_name')<p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="service_name" class="designer-label">Service description <span class="font-normal text-zinc-500 dark:text-zinc-400">(optional)</span></label>
                                <input id="service_name" name="service_name" value="{{ old('service_name', $designerOrder->deliveryQuote?->service_name) }}" class="mt-2 designer-input" placeholder="Doorstep, terminal pickup or local rider" />
                            </div>
                            @if ($designerOrder->fulfilment_method === \App\Enums\FulfilmentMethod::TerminalDelivery)
                                <div class="grid gap-4">
                                    <div><label for="origin_terminal" class="designer-label">Departure terminal</label><input id="origin_terminal" name="origin_terminal" value="{{ old('origin_terminal', $designerOrder->deliveryQuote?->origin_terminal) }}" class="mt-2 designer-input" /></div>
                                    <div><label for="destination_terminal" class="designer-label">Customer collection terminal</label><input id="destination_terminal" name="destination_terminal" value="{{ old('destination_terminal', $designerOrder->deliveryQuote?->destination_terminal) }}" required class="mt-2 designer-input" />@error('destination_terminal')<p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror</div>
                                </div>
                            @endif
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div><label for="delivery_fee" class="designer-label">Delivery fee (₦)</label><input id="delivery_fee" name="delivery_fee" type="number" min="0" step="0.01" value="{{ old('delivery_fee', $designerOrder->deliveryQuote?->delivery_fee_minor ? number_format($designerOrder->deliveryQuote->delivery_fee_minor / 100, 2, '.', '') : '') }}" required class="mt-2 designer-input" />@error('delivery_fee')<p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror</div>
                                <div><label for="packaging_fee" class="designer-label">Packaging fee (₦)</label><input id="packaging_fee" name="packaging_fee" type="number" min="0" step="0.01" value="{{ old('packaging_fee', $designerOrder->deliveryQuote?->packaging_fee_minor ? number_format($designerOrder->deliveryQuote->packaging_fee_minor / 100, 2, '.', '') : '0.00') }}" class="mt-2 designer-input" /></div>
                            </div>
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div><label for="estimated_min_days" class="designer-label">Minimum days</label><input id="estimated_min_days" name="estimated_min_days" type="number" min="0" max="90" value="{{ old('estimated_min_days', $designerOrder->deliveryQuote?->estimated_min_days) }}" required class="mt-2 designer-input" /></div>
                                <div><label for="estimated_max_days" class="designer-label">Maximum days</label><input id="estimated_max_days" name="estimated_max_days" type="number" min="0" max="90" value="{{ old('estimated_max_days', $designerOrder->deliveryQuote?->estimated_max_days) }}" required class="mt-2 designer-input" /></div>
                            </div>
                            <div><label for="expires_at" class="designer-label">Quote valid until</label><input id="expires_at" name="expires_at" type="date" value="{{ old('expires_at', $designerOrder->deliveryQuote?->expires_at?->format('Y-m-d') ?? now()->addDays(3)->format('Y-m-d')) }}" required class="mt-2 designer-input" />@error('expires_at')<p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror</div>
                            <div><label for="designer_note" class="designer-label">Customer note <span class="font-normal text-zinc-500 dark:text-zinc-400">(optional)</span></label><textarea id="designer_note" name="designer_note" rows="3" class="mt-2 designer-input">{{ old('designer_note', $designerOrder->deliveryQuote?->designer_note) }}</textarea></div>
                            <button type="submit" class="designer-button w-full">Send delivery quote</button>
                        </form>
                    @elseif ($designerOrder->status === \App\Enums\OrderStatus::AwaitingPayment)
                        <div class="mt-5 rounded-xl bg-amber-50 p-4 text-sm leading-6 text-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                            Payment has not been confirmed. You can review this order now, but fulfilment actions remain locked.
                        </div>
                    @elseif ($designerOrder->status === \App\Enums\OrderStatus::Processing && $designerOrder->fulfilment_method->requiresQuote())
                        <div class="mt-5 designer-notice">Record the actual dispatch information and upload the waybill or handover evidence. The customer will receive a private six-digit confirmation code.</div>
                        @error('dispatch')<p class="mt-4 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700 dark:bg-red-950/40 dark:text-red-200">{{ $message }}</p>@enderror
                        <form method="POST" action="{{ route('designer.orders.dispatch.store', $designerOrder->reference) }}" enctype="multipart/form-data" class="mt-5 space-y-4">@csrf
                            <div><label for="dispatch_provider" class="designer-label">Rider, park or logistics provider</label><input id="dispatch_provider" name="provider_name" value="{{ old('provider_name', $designerOrder->deliveryQuote?->provider_name) }}" required class="mt-2 designer-input" />@error('provider_name')<p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror</div>
                            <div><label for="dispatch_service" class="designer-label">Service description <span class="font-normal text-zinc-500 dark:text-zinc-400">(optional)</span></label><input id="dispatch_service" name="service_name" value="{{ old('service_name', $designerOrder->deliveryQuote?->service_name) }}" class="mt-2 designer-input" /></div>
                            <div class="grid gap-4 sm:grid-cols-2"><div><label for="dispatch_tracking" class="designer-label">Tracking reference</label><input id="dispatch_tracking" name="tracking_reference" value="{{ old('tracking_reference') }}" class="mt-2 designer-input" />@error('tracking_reference')<p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror</div><div><label for="dispatch_waybill" class="designer-label">Waybill number</label><input id="dispatch_waybill" name="waybill_number" value="{{ old('waybill_number') }}" class="mt-2 designer-input" /></div></div>
                            <div><label for="expected_delivery_at" class="designer-label">Expected delivery date</label><input id="expected_delivery_at" name="expected_delivery_at" type="date" min="{{ now()->toDateString() }}" value="{{ old('expected_delivery_at') }}" required class="mt-2 designer-input" />@error('expected_delivery_at')<p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror</div>
                            <div><label for="dispatch_proof" class="designer-label">Dispatch or waybill proof</label><input id="dispatch_proof" name="dispatch_proof" type="file" accept="image/jpeg,image/png,image/webp,application/pdf" required class="mt-2 designer-input" /><p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">JPG, PNG, WebP or PDF. Maximum 5 MB. Stored privately.</p>@error('dispatch_proof')<p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror</div>
                            <div><label for="dispatch_note" class="designer-label">Customer update <span class="font-normal text-zinc-500 dark:text-zinc-400">(optional)</span></label><textarea id="dispatch_note" name="fulfilment_note" rows="3" class="mt-2 designer-input">{{ old('fulfilment_note') }}</textarea></div>
                            <button type="submit" class="designer-button w-full">Record dispatch and notify customer</button>
                        </form>
                        <details class="mt-5 border-t border-asonex-gold/15 pt-5"><summary class="cursor-pointer text-sm font-semibold text-red-600 dark:text-red-400">Cancel this order</summary><form method="POST" action="{{ route('designer.orders.status.update', $designerOrder->reference) }}" class="mt-4 space-y-3">@csrf @method('PATCH')<input type="hidden" name="status" value="cancelled"><textarea name="cancellation_reason" rows="3" required class="designer-input" placeholder="Explain the cancellation to the customer."></textarea><p class="text-xs leading-5 text-zinc-500 dark:text-zinc-400">Cancelling a paid order gives the customer a full refund, including their platform fee. That fee is taken from your future earnings.</p><button type="submit" class="designer-button-danger w-full">Cancel and request refund</button></form></details>
                    @elseif (in_array($designerOrder->status, [\App\Enums\OrderStatus::Shipped, \App\Enums\OrderStatus::ReadyForPickup], true))
                        @if ($designerOrder->fulfilment)
                            <div class="mt-5 space-y-3 rounded-xl bg-zinc-50 p-4 text-sm dark:bg-zinc-800">
                                @if($designerOrder->fulfilment->provider_name)<p><span class="text-zinc-500 dark:text-zinc-400">Provider:</span> <strong>{{ $designerOrder->fulfilment->provider_name }}</strong></p>@endif
                                @if($designerOrder->fulfilment->tracking_reference)<p><span class="text-zinc-500 dark:text-zinc-400">Tracking:</span> <strong>{{ $designerOrder->fulfilment->tracking_reference }}</strong></p>@endif
                                @if($designerOrder->fulfilment->waybill_number)<p><span class="text-zinc-500 dark:text-zinc-400">Waybill:</span> <strong>{{ $designerOrder->fulfilment->waybill_number }}</strong></p>@endif
                                @if($designerOrder->fulfilment->proof_path)<a href="{{ route('fulfilments.proof', $designerOrder->fulfilment->id) }}" class="inline-flex font-bold text-asonex-emerald dark:text-asonex-gold">Download dispatch proof</a>@endif
                                @if($designerOrder->fulfilment->delivery_proof_path)<a href="{{ route('fulfilments.proof', [$designerOrder->fulfilment->id, 'kind' => 'delivery']) }}" class="ml-4 inline-flex font-bold text-asonex-emerald dark:text-asonex-gold">Download delivery proof</a>@endif
                            </div>
                        @endif
                        @php($deliveryProof = $designerOrder->fulfilment)
                        @if ($designerOrder->status === \App\Enums\OrderStatus::Shipped && $deliveryProof)
                            @if ($deliveryProof->not_received_at)
                                <div class="mt-5 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm leading-6 text-amber-900 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200"><strong class="block">The customer says this order has not arrived.</strong>“{{ $deliveryProof->not_received_note }}” Asonex is checking your delivery proof and will decide. Have your courier or rider details ready.</div>
                            @elseif ($deliveryProof->delivery_claimed_at)
                                <div class="mt-5 rounded-xl bg-emerald-50 p-4 text-sm leading-6 text-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-200">You marked this order as delivered. It is confirmed automatically on <strong>{{ $deliveryProof->autoConfirmsAt()->format('D, j M, g:i A') }}</strong> unless the customer says it has not arrived.</div>
                            @else
                                <form method="POST" action="{{ route('designer.orders.delivery-proof.store', $designerOrder->reference) }}" enctype="multipart/form-data" class="mt-5 space-y-3 rounded-xl border border-asonex-gold/25 p-4">@csrf
                                    <p class="text-sm font-semibold text-asonex-charcoal dark:text-white">Delivered, but no handover code?</p>
                                    <p class="text-xs leading-5 text-zinc-500 dark:text-zinc-400">Upload proof, such as a photo of the customer with the parcel, the rider’s delivery note or the motor-park receipt. The customer then has {{ config('marketplace.delivery_proof_hours') }} hours to say it has not arrived; otherwise the order is confirmed.</p>
                                    <input type="file" name="delivery_proof" accept=".jpg,.jpeg,.png,.webp,.pdf" required class="designer-input">
                                    @error('delivery_proof')<p class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                                    <button type="submit" class="designer-button-outline w-full">Mark as delivered with proof</button>
                                </form>
                            @endif
                        @endif
                        <div class="mt-5 rounded-xl bg-emerald-50 p-4 text-sm leading-6 text-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-200">At handover, ask the customer for the private six-digit code shown in their account. Do not ask for it before they receive the order.</div>
                        <form method="POST" action="{{ route('designer.orders.delivery-confirmation.store', $designerOrder->reference) }}" class="mt-5 space-y-4">@csrf<div><label for="confirmation_code" class="designer-label">Customer handover code</label><input id="confirmation_code" name="confirmation_code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required class="mt-2 designer-input font-mono text-xl tracking-[0.25em]" />@error('confirmation_code')<p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror</div><button type="submit" class="designer-button w-full">Confirm handover</button></form>
                    @elseif ($availableTransitions === [])
                        <div class="mt-5 designer-notice">
                            This order has reached its final status. No further action is required.
                        </div>
                        @if ($designerOrder->review)<div class="mt-5 border-t border-asonex-gold/15 pt-5"><p class="text-xs font-bold uppercase tracking-[0.14em] text-asonex-wine dark:text-asonex-gold">Verified customer rating</p><p class="mt-2 text-xl text-amber-700">{{ str_repeat('★', $designerOrder->review->rating) }}<span class="text-zinc-200 dark:text-zinc-700">{{ str_repeat('★', 5 - $designerOrder->review->rating) }}</span></p>@if($designerOrder->review->comment)<p class="mt-3 text-sm leading-6 text-zinc-600 dark:text-zinc-300">{{ $designerOrder->review->comment }}</p>@endif</div>@endif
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
                                            <label for="tracking_reference" class="designer-label">Tracking reference <span class="font-normal text-zinc-500 dark:text-zinc-400">(optional)</span></label>
                                            <input id="tracking_reference" name="tracking_reference" value="{{ old('tracking_reference') }}" class="mt-2 designer-input" />
                                            @error('tracking_reference')<p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                                        </div>
                                    @endif

                                    @if (in_array($nextStatus, [\App\Enums\OrderStatus::Shipped, \App\Enums\OrderStatus::ReadyForPickup], true))
                                        <div>
                                            <label for="fulfilment_note" class="designer-label">Customer update <span class="font-normal text-zinc-500 dark:text-zinc-400">(optional)</span></label>
                                            <textarea id="fulfilment_note" name="fulfilment_note" rows="3" class="mt-2 designer-input">{{ old('fulfilment_note') }}</textarea>
                                            @error('fulfilment_note')<p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                                        </div>
                                    @endif

                                    @if ($nextStatus === \App\Enums\OrderStatus::Processing && $designerOrder->customRequest)
                                        @php($advance = app(\App\Services\DesignerFinanceService::class)->advanceFor($designerOrder))
                                        <p class="designer-notice">{{ $advance['amount'] > 0 ? 'Starting work requests an upfront payment of ₦'.number_format($advance['amount'] / 100, 2).' ('.$advance['percent'].'%).' : 'No upfront payment: '.$advance['reason'] }}</p>
                                        <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="measurements_confirmed" value="1" required class="size-5 shrink-0 accent-asonex-emerald"> I have checked the measurements and they are enough to start.</label>
                                        @error('measurements_confirmed')<p class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                                    @endif

                                    <button type="submit" class="designer-button w-full">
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
                            <details class="mt-5 border-t border-asonex-gold/15 pt-5">
                                <summary class="cursor-pointer text-sm font-semibold text-red-700 dark:text-red-300">Cancel this order</summary>
                                <form method="POST" action="{{ route('designer.orders.status.update', $designerOrder->reference) }}" class="mt-4 space-y-3">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="cancelled" />
                                    <label for="cancellation_reason" class="designer-label">Reason for cancellation</label>
                                    <textarea id="cancellation_reason" name="cancellation_reason" rows="3" required class="designer-input">{{ old('cancellation_reason') }}</textarea>
                                    @error('cancellation_reason')<p class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                                    <p class="text-xs leading-5 text-zinc-500 dark:text-zinc-400">Cancelling a paid order gives the customer a full refund, including their platform fee. That fee is taken from your future earnings.</p>
                                    <button type="submit" class="designer-button-danger w-full">Cancel and request refund</button>
                                </form>
                            </details>
                        @endif
                    @endif
                </section>

                @if ($designerOrder->order->payment_status !== \App\Enums\PaymentStatus::Pending && $designerOrder->order->payment_status !== \App\Enums\PaymentStatus::Failed)
                    <section class="designer-panel p-6">
                        <h2 class="designer-section-title !text-xl">Your money</h2>
                        <dl class="mt-4 space-y-3 text-sm">
                            <div class="flex justify-between gap-3"><dt class="text-zinc-500 dark:text-zinc-400">Order value</dt><dd class="font-semibold">{{ $designerOrder->formattedTotal() }}</dd></div>
                            @if ($designerOrder->payout_deduction_minor > 0)<div class="flex justify-between gap-3"><dt class="text-zinc-500 dark:text-zinc-400">Refunds and returns</dt><dd class="font-semibold text-red-700 dark:text-red-300">−₦{{ number_format($designerOrder->payout_deduction_minor / 100, 2) }}</dd></div>@endif
                            <div class="flex justify-between gap-3"><dt class="text-zinc-500 dark:text-zinc-400">Sent to you</dt><dd class="font-semibold">₦{{ number_format($designerOrder->sentMinor() / 100, 2) }}</dd></div>
                            @if ($designerOrder->beingSentMinor() > 0)<div class="flex justify-between gap-3"><dt class="text-zinc-500 dark:text-zinc-400">Being processed</dt><dd class="font-semibold">₦{{ number_format($designerOrder->beingSentMinor() / 100, 2) }}</dd></div>@endif
                            @if ($designerOrder->recoveredMinor() > 0)<div class="flex justify-between gap-3"><dt class="text-zinc-500 dark:text-zinc-400">Used to repay a balance</dt><dd class="font-semibold">₦{{ number_format($designerOrder->recoveredMinor() / 100, 2) }}</dd></div>@endif
                            <div class="flex justify-between gap-3 border-t border-asonex-gold/15 pt-3"><dt class="font-semibold">Remaining</dt><dd class="font-bold">₦{{ number_format($designerOrder->remainingMinor() / 100, 2) }}</dd></div>
                        </dl>
                        @if ($designerOrder->payout_status)<p class="mt-4 text-sm text-zinc-500 dark:text-zinc-400">{{ $designerOrder->payout_status->label() }}@if ($designerOrder->payout_status === \App\Enums\PayoutStatus::Holding && $designerOrder->report_window_ends_at) ({{ $designerOrder->report_window_ends_at->format('D, j M, g:i A') }})@endif</p>@endif
                        @if ($designerOrder->advance_note)<p class="designer-notice mt-4">No upfront payment: {{ $designerOrder->advance_note }}</p>@endif
                        @foreach ($designerOrder->issues as $issue)<a href="{{ route('issues.show', $issue) }}" class="mt-3 block text-sm font-bold text-asonex-emerald dark:text-asonex-gold">{{ $issue->reference }} · {{ $issue->status->label() }}</a>@endforeach
                        <a href="{{ route('designer.earnings') }}" class="designer-button-outline mt-5 w-full">View earnings</a>
                    </section>
                @endif

                <section class="rounded-[1.5rem] bg-asonex-charcoal p-6 text-white">
                    <p class="designer-eyebrow">Order progress</p>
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
