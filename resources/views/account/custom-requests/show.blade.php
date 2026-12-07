<x-layouts::account :title="$customRequest->reference">
    @if(session('status'))<div class="mb-4 rounded-xl bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm font-semibold text-red-800">{{ $errors->first() }}</div>@endif
    <header class="designer-page-header mt-1">
        <a href="{{ route('account.custom-requests.index') }}" class="designer-back-link"><flux:icon.arrow-left class="size-4" /> Custom requests</a>
        <div class="mt-5 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div class="min-w-0">
                <p class="designer-eyebrow">{{ $customRequest->reference }}</p>
                <h1 class="designer-page-title break-words">{{ $customRequest->outfit_type }}</h1>
                <p class="designer-page-copy">with {{ $customRequest->designerProfile->brand_name }}</p>
            </div>
            <span class="designer-pill w-fit shrink-0">{{ $customRequest->status->label() }}</span>
        </div>
    </header>
    <div class="mt-6 grid gap-6 lg:grid-cols-[1.25fr_.75fr]">
        <div class="min-w-0 space-y-6">
            <section class="designer-panel p-6"><h2 class="designer-section-title">Request brief</h2><p class="mt-4 whitespace-pre-line text-sm leading-7 text-black/65">{{ $customRequest->description }}</p><dl class="mt-5 grid grid-cols-2 gap-4 text-sm"><div><dt class="text-black/60">Quantity</dt><dd class="mt-1 font-semibold">{{ $customRequest->quantity }}</dd></div><div><dt class="text-black/60">Budget</dt><dd class="mt-1 font-semibold">{{ $customRequest->formattedBudget() ?? 'Open' }}</dd></div><div><dt class="text-black/60">Fabric</dt><dd class="mt-1 font-semibold">{{ $customRequest->fabric_source->label() }}</dd></div><div><dt class="text-black/60">Fulfilment</dt><dd class="mt-1 font-semibold">{{ $customRequest->fulfilment_method->label() }}</dd></div></dl>@if($customRequest->attachments->isNotEmpty())<div class="mt-5 flex flex-wrap gap-2">@foreach($customRequest->attachments as $attachment)<a href="{{ route('custom-request-attachments.show',$attachment) }}" class="designer-button-outline">Reference {{ $loop->iteration }}</a>@endforeach</div>@endif</section>
            <section class="designer-panel p-6"><div class="flex items-center justify-between"><h2 class="designer-section-title">Quotes</h2><span class="text-sm text-black/60">{{ $customRequest->quotes->count() }} version(s)</span></div><div class="mt-5 space-y-4">@forelse($customRequest->quotes->sortByDesc('version') as $quote)<article class="rounded-2xl border p-4 sm:p-5 {{ $quote->status === \App\Enums\CustomQuoteStatus::Sent ? 'border-asonex-gold bg-asonex-gold/5' : 'border-asonex-gold/20' }}"><div class="flex flex-wrap items-start justify-between gap-x-4 gap-y-1"><div class="min-w-0"><p class="text-xs font-bold uppercase tracking-wider text-black/60">Quote v{{ $quote->version }} · {{ ucfirst($quote->status->value) }}</p><p class="mt-2 text-2xl font-bold">{{ $quote->formattedSubtotal() }}</p></div><p class="text-sm text-black/60">{{ $quote->production_days }} production days</p></div><div class="mt-4 divide-y divide-asonex-gold/15">@foreach($quote->line_items as $item)<div class="flex justify-between gap-4 py-2 text-sm"><span>{{ $item['description'] }}</span><strong>₦{{ number_format($item['amount_minor']/100,2) }}</strong></div>@endforeach</div>@if($quote->notes)<p class="mt-4 text-sm leading-6 text-black/60">{{ $quote->notes }}</p>@endif @if($quote->status === \App\Enums\CustomQuoteStatus::Sent)@php($platformFee = app(\App\Services\PlatformFee::class)->calculate($quote->subtotal_minor))<p class="mt-4 text-sm text-black/60">Platform fee: <strong>₦{{ number_format($platformFee / 100, 2) }}</strong>. You pay <strong>₦{{ number_format(($quote->subtotal_minor + $platformFee) / 100, 2) }}</strong> plus any delivery.</p><div class="mt-5 flex flex-col gap-3 sm:flex-row sm:items-end"><form method="POST" action="{{ route('account.custom-requests.quotes.accept',[$customRequest,$quote]) }}" class="min-w-0 flex-1">@csrf<label class="mb-3 flex items-start gap-2 text-xs leading-5 text-black/70"><input type="checkbox" name="accept_terms" value="1" required class="mt-0.5 size-4 shrink-0 rounded border-asonex-gold/50 text-asonex-emerald"><span>I agree to the <a href="{{ route('policies.terms') }}" target="_blank" class="font-semibold underline">terms</a> and <a href="{{ route('policies.returns') }}" target="_blank" class="font-semibold underline">returns policy</a>. Custom pieces cannot be returned because I changed my mind.</span></label>@error('accept_terms')<p class="mb-2 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror<button class="w-full designer-button">Accept quote</button></form><form method="POST" action="{{ route('account.custom-requests.quotes.decline',[$customRequest,$quote]) }}" class="sm:shrink-0">@csrf<button class="designer-button-danger w-full sm:w-auto">Decline</button></form></div>@endif</article>@empty<p class="rounded-xl bg-asonex-ivory p-4 text-sm text-black/60">The designer is reviewing your brief. Their quote will appear here.</p>@endforelse</div></section>
            @if($customRequest->productionUpdates->isNotEmpty())<section class="designer-panel p-6"><h2 class="designer-section-title">Production timeline</h2><div class="mt-5 space-y-5 border-l-2 border-asonex-gold/40 pl-5">@foreach($customRequest->productionUpdates as $update)<article><p class="text-xs font-bold uppercase tracking-wider text-asonex-wine">{{ $update->stage->label() }} · {{ $update->created_at->format('d M, g:i A') }}</p><p class="mt-2 text-sm leading-6 text-black/60">{{ $update->message }}</p>@if($update->image_path)<a href="{{ route('custom-production-updates.image',$update) }}" class="inline-flex min-h-11 items-center text-sm font-semibold text-asonex-emerald">View progress image</a>@endif</article>@endforeach</div></section>@endif
        </div>
        <aside class="space-y-6">
            @if($customRequest->designerOrder)<section class="designer-panel p-5"><h2 class="designer-section-title !text-lg">Order and payment</h2><p class="mt-2 text-sm text-black/60">This request is now linked to {{ $customRequest->designerOrder->order->order_number }}.</p><a href="{{ route('account.orders.show',$customRequest->designerOrder->order->order_number) }}" class="mt-4 inline-flex rounded-xl bg-asonex-charcoal px-4 py-2.5 text-sm font-bold text-white">Open order</a></section>@endif
            @foreach($customRequest->fittingAppointments->where('status', \App\Enums\FittingStatus::Proposed) as $appointment)
                <section class="rounded-2xl border border-asonex-gold bg-white p-5 shadow-sm">
                    <p class="text-xs font-bold uppercase tracking-wider text-asonex-wine">Fitting proposed</p>
                    <p class="mt-2 font-semibold">{{ $appointment->scheduled_at->format('D, j M Y · g:i A') }}</p>
                    <p class="mt-2 text-sm leading-6 text-black/60">{{ str($appointment->mode)->replace('_', ' ')->title() }}@if($appointment->address) · {{ $appointment->address }}@endif</p>
                    @if($appointment->instructions)<p class="mt-2 text-sm leading-6 text-black/60">{{ $appointment->instructions }}</p>@endif
                    <div class="mt-4 flex flex-wrap gap-2">
                        @foreach(['accepted' => 'Accept', 'declined' => 'Decline'] as $value => $label)
                            <form method="POST" action="{{ route('account.custom-requests.fittings.update', [$customRequest, $appointment]) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="{{ $value }}">
                                <button class="{{ $value === 'accepted' ? 'designer-button' : 'designer-button-outline' }}">{{ $label }}</button>
                            </form>
                        @endforeach
                    </div>
                    <details class="mt-4 border-t border-asonex-gold/20 pt-4">
                        <summary class="cursor-pointer text-sm font-bold text-asonex-emerald">Request another time</summary>
                        <form method="POST" action="{{ route('account.custom-requests.fittings.update', [$customRequest, $appointment]) }}" class="mt-4 space-y-3">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="reschedule_requested">
                            <label class="block text-xs font-bold text-black/60">Preferred date and time
                                <input type="datetime-local" name="requested_scheduled_at" min="{{ now()->addHour()->format('Y-m-d\TH:i') }}" required class="mt-2 designer-input">
                            </label>
                            <label class="block text-xs font-bold text-black/60">Reason or availability
                                <textarea name="response_note" rows="3" maxlength="1000" required class="mt-2 designer-input" placeholder="Suggest times that work for you"></textarea>
                            </label>
                            <button class="w-full designer-button">Send reschedule request</button>
                        </form>
                    </details>
                </section>
            @endforeach
            @if($customRequest->fittingAppointments->where('status', '!=', \App\Enums\FittingStatus::Proposed)->isNotEmpty())
                <section class="designer-panel p-5">
                    <h2 class="designer-section-title !text-lg">Fitting history</h2>
                    <div class="mt-4 space-y-3">
                        @foreach($customRequest->fittingAppointments->where('status', '!=', \App\Enums\FittingStatus::Proposed)->sortByDesc('id') as $appointment)
                            <div class="rounded-xl bg-asonex-ivory p-3 text-sm">
                                <div class="flex items-start justify-between gap-3"><strong>{{ $appointment->scheduled_at->format('d M Y, g:i A') }}</strong><span class="text-xs font-bold text-asonex-wine">{{ $appointment->status->label() }}</span></div>
                                @if($appointment->requested_scheduled_at)<p class="mt-2 text-black/60">Preferred alternative: {{ $appointment->requested_scheduled_at->format('d M Y, g:i A') }}</p>@endif
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif
            <section class="designer-panel p-5"><h2 class="designer-section-title !text-lg">Conversation</h2><div class="mt-4 max-h-80 space-y-3 overflow-y-auto">@forelse($customRequest->messages as $message)<div class="rounded-xl p-3 text-sm {{ $message->user_id===auth()->id()?'ml-6 bg-asonex-emerald text-white':'mr-6 bg-asonex-ivory' }}"><p class="font-semibold">{{ $message->user->name }}</p><p class="mt-1 leading-5 opacity-80">{{ $message->body }}</p></div>@empty<p class="text-sm text-black/60">No messages yet.</p>@endforelse</div><form method="POST" action="{{ route('custom-requests.messages.store',$customRequest) }}" class="mt-4">@csrf<textarea aria-label="Message the designer" name="body" rows="3" required class="designer-input" placeholder="Ask a question or clarify your request"></textarea>@if($customRequest->status === \App\Enums\CustomRequestStatus::QuoteSent)<label class="mt-2 flex items-center gap-2 text-xs"><input type="checkbox" name="request_changes" value="1"> Mark this as a quote revision request</label>@endif<button class="mt-3 w-full designer-button">Send message</button></form></section>
        </aside>
    </div>
</x-layouts::account>
