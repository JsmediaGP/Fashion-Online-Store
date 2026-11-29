<x-layouts::account :title="$customRequest->reference">
    <a href="{{ route('account.custom-requests.index') }}" class="text-sm font-semibold text-asonex-emerald">← Custom requests</a>
    @if(session('status'))<div class="mt-4 rounded-xl bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="mt-4 rounded-xl bg-red-50 px-4 py-3 text-sm font-semibold text-red-800">{{ $errors->first() }}</div>@endif
    <header class="mt-5 rounded-3xl bg-asonex-emerald px-6 py-7 text-white sm:px-8"><div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between"><div><p class="text-xs font-bold uppercase tracking-[.18em] text-asonex-gold">{{ $customRequest->reference }}</p><h1 class="mt-2 font-display text-4xl font-semibold">{{ $customRequest->outfit_type }}</h1><p class="mt-2 text-sm text-white/70">with {{ $customRequest->designerProfile->brand_name }}</p></div><span class="w-fit rounded-full bg-white/10 px-4 py-2 text-sm font-bold">{{ $customRequest->status->label() }}</span></div></header>
    <div class="mt-6 grid gap-6 lg:grid-cols-[1.25fr_.75fr]">
        <main class="space-y-6">
            <section class="rounded-2xl bg-white p-6 shadow-sm"><h2 class="font-display text-2xl font-semibold">Request brief</h2><p class="mt-4 whitespace-pre-line text-sm leading-7 text-black/65">{{ $customRequest->description }}</p><dl class="mt-5 grid grid-cols-2 gap-4 text-sm"><div><dt class="text-black/40">Quantity</dt><dd class="mt-1 font-semibold">{{ $customRequest->quantity }}</dd></div><div><dt class="text-black/40">Budget</dt><dd class="mt-1 font-semibold">{{ $customRequest->formattedBudget() ?? 'Open' }}</dd></div><div><dt class="text-black/40">Fabric</dt><dd class="mt-1 font-semibold">{{ $customRequest->fabric_source->label() }}</dd></div><div><dt class="text-black/40">Fulfilment</dt><dd class="mt-1 font-semibold">{{ $customRequest->fulfilment_method->label() }}</dd></div></dl>@if($customRequest->attachments->isNotEmpty())<div class="mt-5 flex flex-wrap gap-2">@foreach($customRequest->attachments as $attachment)<a href="{{ route('custom-request-attachments.show',$attachment) }}" class="rounded-lg bg-asonex-ivory px-3 py-2 text-xs font-semibold text-asonex-emerald">Reference {{ $loop->iteration }}</a>@endforeach</div>@endif</section>
            <section class="rounded-2xl bg-white p-6 shadow-sm"><div class="flex items-center justify-between"><h2 class="font-display text-2xl font-semibold">Quotes</h2><span class="text-sm text-black/40">{{ $customRequest->quotes->count() }} version(s)</span></div><div class="mt-5 space-y-4">@forelse($customRequest->quotes->sortByDesc('version') as $quote)<article class="rounded-2xl border p-5 {{ $quote->status === \App\Enums\CustomQuoteStatus::Sent ? 'border-asonex-gold bg-asonex-gold/5' : 'border-black/10' }}"><div class="flex items-start justify-between gap-4"><div><p class="text-xs font-bold uppercase tracking-wider text-black/40">Quote v{{ $quote->version }} · {{ ucfirst($quote->status->value) }}</p><p class="mt-2 text-2xl font-bold">{{ $quote->formattedSubtotal() }}</p></div><p class="text-sm text-black/50">{{ $quote->production_days }} production days</p></div><div class="mt-4 divide-y divide-black/10">@foreach($quote->line_items as $item)<div class="flex justify-between gap-4 py-2 text-sm"><span>{{ $item['description'] }}</span><strong>₦{{ number_format($item['amount_minor']/100,2) }}</strong></div>@endforeach</div>@if($quote->notes)<p class="mt-4 text-sm leading-6 text-black/55">{{ $quote->notes }}</p>@endif @if($quote->status === \App\Enums\CustomQuoteStatus::Sent)<div class="mt-5 flex gap-3"><form method="POST" action="{{ route('account.custom-requests.quotes.accept',[$customRequest,$quote]) }}" class="flex-1">@csrf<button class="w-full rounded-xl bg-asonex-emerald px-4 py-3 text-sm font-bold text-white">Accept quote</button></form><form method="POST" action="{{ route('account.custom-requests.quotes.decline',[$customRequest,$quote]) }}">@csrf<button class="rounded-xl border border-asonex-wine px-4 py-3 text-sm font-bold text-asonex-wine">Decline</button></form></div>@endif</article>@empty<p class="rounded-xl bg-asonex-ivory p-4 text-sm text-black/50">The designer is reviewing your brief. Their quote will appear here.</p>@endforelse</div></section>
            @if($customRequest->productionUpdates->isNotEmpty())<section class="rounded-2xl bg-white p-6 shadow-sm"><h2 class="font-display text-2xl font-semibold">Production timeline</h2><div class="mt-5 space-y-5 border-l-2 border-asonex-gold/40 pl-5">@foreach($customRequest->productionUpdates as $update)<article><p class="text-xs font-bold uppercase tracking-wider text-asonex-wine">{{ $update->stage->label() }} · {{ $update->created_at->format('d M, g:i A') }}</p><p class="mt-2 text-sm leading-6 text-black/60">{{ $update->message }}</p>@if($update->image_path)<a href="{{ route('custom-production-updates.image',$update) }}" class="mt-2 inline-block text-sm font-semibold text-asonex-emerald">View progress image</a>@endif</article>@endforeach</div></section>@endif
        </main>
        <aside class="space-y-6">
            @if($customRequest->designerOrder)<section class="rounded-2xl bg-white p-5 shadow-sm"><h2 class="font-semibold">Order and payment</h2><p class="mt-2 text-sm text-black/50">This request is now linked to {{ $customRequest->designerOrder->order->order_number }}.</p><a href="{{ route('account.orders.show',$customRequest->designerOrder->order->order_number) }}" class="mt-4 inline-flex rounded-xl bg-asonex-charcoal px-4 py-2.5 text-sm font-bold text-white">Open order</a></section>@endif
            @foreach($customRequest->fittingAppointments->where('status', \App\Enums\FittingStatus::Proposed) as $appointment)
                <section class="rounded-2xl border border-asonex-gold bg-white p-5 shadow-sm">
                    <p class="text-xs font-bold uppercase tracking-wider text-asonex-wine">Fitting proposed</p>
                    <p class="mt-2 font-semibold">{{ $appointment->scheduled_at->format('D, j M Y · g:i A') }}</p>
                    <p class="mt-2 text-sm leading-6 text-black/55">{{ str($appointment->mode)->replace('_', ' ')->title() }}@if($appointment->address) · {{ $appointment->address }}@endif</p>
                    @if($appointment->instructions)<p class="mt-2 text-sm leading-6 text-black/55">{{ $appointment->instructions }}</p>@endif
                    <div class="mt-4 flex flex-wrap gap-2">
                        @foreach(['accepted' => 'Accept', 'declined' => 'Decline'] as $value => $label)
                            <form method="POST" action="{{ route('account.custom-requests.fittings.update', [$customRequest, $appointment]) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="{{ $value }}">
                                <button class="rounded-lg px-3 py-2 text-sm font-bold {{ $value === 'accepted' ? 'bg-asonex-emerald text-white' : 'border border-black/15' }}">{{ $label }}</button>
                            </form>
                        @endforeach
                    </div>
                    <details class="mt-4 border-t border-black/10 pt-4">
                        <summary class="cursor-pointer text-sm font-bold text-asonex-emerald">Request another time</summary>
                        <form method="POST" action="{{ route('account.custom-requests.fittings.update', [$customRequest, $appointment]) }}" class="mt-4 space-y-3">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="reschedule_requested">
                            <label class="block text-xs font-bold text-black/60">Preferred date and time
                                <input type="datetime-local" name="requested_scheduled_at" min="{{ now()->addHour()->format('Y-m-d\TH:i') }}" required class="mt-2 w-full rounded-xl border-black/15 text-sm">
                            </label>
                            <label class="block text-xs font-bold text-black/60">Reason or availability
                                <textarea name="response_note" rows="3" maxlength="1000" required class="mt-2 w-full rounded-xl border-black/15 text-sm" placeholder="Suggest times that work for you"></textarea>
                            </label>
                            <button class="w-full rounded-xl bg-asonex-charcoal px-4 py-3 text-sm font-bold text-white">Send reschedule request</button>
                        </form>
                    </details>
                </section>
            @endforeach
            @if($customRequest->fittingAppointments->where('status', '!=', \App\Enums\FittingStatus::Proposed)->isNotEmpty())
                <section class="rounded-2xl bg-white p-5 shadow-sm">
                    <h2 class="font-semibold">Fitting history</h2>
                    <div class="mt-4 space-y-3">
                        @foreach($customRequest->fittingAppointments->where('status', '!=', \App\Enums\FittingStatus::Proposed)->sortByDesc('id') as $appointment)
                            <div class="rounded-xl bg-asonex-ivory p-3 text-sm">
                                <div class="flex items-start justify-between gap-3"><strong>{{ $appointment->scheduled_at->format('d M Y, g:i A') }}</strong><span class="text-xs font-bold text-asonex-wine">{{ $appointment->status->label() }}</span></div>
                                @if($appointment->requested_scheduled_at)<p class="mt-2 text-black/55">Preferred alternative: {{ $appointment->requested_scheduled_at->format('d M Y, g:i A') }}</p>@endif
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif
            <section class="rounded-2xl bg-white p-5 shadow-sm"><h2 class="font-semibold">Conversation</h2><div class="mt-4 max-h-80 space-y-3 overflow-y-auto">@forelse($customRequest->messages as $message)<div class="rounded-xl p-3 text-sm {{ $message->user_id===auth()->id()?'ml-6 bg-asonex-emerald text-white':'mr-6 bg-asonex-ivory' }}"><p class="font-semibold">{{ $message->user->name }}</p><p class="mt-1 leading-5 opacity-80">{{ $message->body }}</p></div>@empty<p class="text-sm text-black/45">No messages yet.</p>@endforelse</div><form method="POST" action="{{ route('custom-requests.messages.store',$customRequest) }}" class="mt-4">@csrf<textarea name="body" rows="3" required class="w-full rounded-xl border-black/15" placeholder="Ask a question or clarify your request"></textarea>@if($customRequest->status === \App\Enums\CustomRequestStatus::QuoteSent)<label class="mt-2 flex items-center gap-2 text-xs"><input type="checkbox" name="request_changes" value="1"> Mark this as a quote revision request</label>@endif<button class="mt-3 w-full rounded-xl bg-asonex-charcoal px-4 py-3 text-sm font-bold text-white">Send message</button></form></section>
        </aside>
    </div>
</x-layouts::account>
