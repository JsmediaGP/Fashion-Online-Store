<x-layouts::app title="Custom request {{ $customRequest->reference }}">
    @php
        $canQuote = $customRequest->status->isBeforeAgreement();
        $canDecline = $canQuote;
        $canStartReview = in_array($customRequest->status, [\App\Enums\CustomRequestStatus::Submitted, \App\Enums\CustomRequestStatus::ChangesRequested], true);
        $cancellationUnderReview = (bool) $customRequest->designerOrder?->hasPendingCancellation();
        $canProduce = $customRequest->designerOrder?->order?->payment_status === \App\Enums\PaymentStatus::Paid
            && $customRequest->status->isInProduction()
            && ! $cancellationUnderReview;
    @endphp

    <div class="designer-page">
        <header class="designer-page-header">
            <a href="{{ route('designer.custom-requests.index') }}" class="designer-back-link"><flux:icon.arrow-left class="size-4" /> All custom requests</a>
            <div class="mt-5 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="min-w-0">
                    <p class="designer-eyebrow">{{ $customRequest->reference }}</p>
                    <h1 class="designer-page-title break-words">{{ $customRequest->outfit_type }}</h1>
                    <p class="designer-page-copy">{{ $customRequest->user->name }} · {{ $customRequest->quantity }} {{ str('piece')->plural($customRequest->quantity) }}</p>
                </div>
                <span class="designer-pill w-fit shrink-0">{{ $customRequest->status->label() }}</span>
            </div>
        </header>

        @if(session('status'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-200">{{ session('status') }}</div>
        @endif
        @if($errors->any())
            <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-800 dark:border-red-900 dark:bg-red-950/40 dark:text-red-200">{{ $errors->first() }}</div>
        @endif
        @if($cancellationUnderReview)
            <div class="designer-notice">A cancellation request is under review. Production is paused until a decision is made.</div>
        @endif

        <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1.15fr)_minmax(0,.85fr)]">
            <div class="space-y-6">
                <section class="designer-panel overflow-hidden">
                    <div class="designer-panel-header">
                        <h2 class="designer-section-title">Customer brief</h2>
                        <p class="shrink-0 font-bold text-asonex-charcoal dark:text-white">{{ $customRequest->formattedBudget() ?? 'Open budget' }}</p>
                    </div>
                    <div class="space-y-6 p-5 sm:p-6">
                        <p class="whitespace-pre-line leading-7 text-zinc-600 dark:text-zinc-300">{{ $customRequest->description }}</p>
                        <dl class="grid grid-cols-2 gap-4 text-sm sm:grid-cols-4">
                            @foreach([
                                'Fabric' => $customRequest->fabric_source->label(),
                                'Colour' => $customRequest->color ?: 'Open',
                                'Needed' => $customRequest->desired_date?->format('d M Y') ?? 'Flexible',
                                'Fulfilment' => $customRequest->fulfilment_method->label(),
                            ] as $term => $detail)
                                <div>
                                    <dt class="text-zinc-500 dark:text-zinc-400">{{ $term }}</dt>
                                    <dd class="mt-1 font-semibold text-asonex-charcoal dark:text-white">{{ $detail }}</dd>
                                </div>
                            @endforeach
                        </dl>
                        <div class="rounded-2xl border border-asonex-gold/20 bg-asonex-ivory/70 p-5 dark:border-white/10 dark:bg-white/5">
                            <h3 class="font-semibold text-asonex-charcoal dark:text-white">Measurement snapshot ({{ $customRequest->measurement_snapshot['unit'] }})</h3>
                            <dl class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3">
                                @foreach($customRequest->measurement_snapshot['measurements'] as $key => $value)
                                    <div>
                                        <dt class="text-xs capitalize text-zinc-500 dark:text-zinc-400">{{ str($key)->replace('_', ' ') }}</dt>
                                        <dd class="font-semibold text-asonex-charcoal dark:text-white">{{ $value }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        </div>
                        @if($customRequest->attachments->isNotEmpty())
                            <div class="flex flex-wrap gap-2">
                                @foreach($customRequest->attachments as $attachment)
                                    <a href="{{ route('custom-request-attachments.show', $attachment) }}" class="designer-button-outline"><flux:icon.arrow-down-tray class="size-4" /> Reference {{ $loop->iteration }}</a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </section>

                @if($canQuote)
                    <section class="designer-panel overflow-hidden">
                        <div class="designer-panel-header">
                            <h2 class="designer-section-title">{{ $customRequest->quotes->isEmpty() ? 'Send a quote' : 'Send a revised quote' }}</h2>
                        </div>
                        <form method="POST" action="{{ route('designer.custom-requests.quotes.store', $customRequest) }}" class="space-y-5 p-5 sm:p-6">
                            @csrf
                            <fieldset x-data="{ rows: 2 }">
                                <legend class="designer-label">Quote items</legend>
                                <template x-for="i in rows" :key="i">
                                    <div class="mt-3 grid gap-3 sm:grid-cols-[1fr_10rem]">
                                        <input :name="`line_items[${i-1}][description]`" :aria-label="`Item ${i} description`" class="designer-input" placeholder="Design, fabric, labour..." maxlength="200" required>
                                        <input :name="`line_items[${i-1}][amount]`" :aria-label="`Item ${i} amount in naira`" type="number" min="0" step="0.01" class="designer-input" placeholder="₦ amount" required>
                                    </div>
                                </template>
                                <div class="mt-3 flex gap-5">
                                    <button type="button" x-show="rows < 10" @click="rows++" class="inline-flex min-h-11 items-center text-sm font-bold text-asonex-emerald hover:text-asonex-wine dark:text-asonex-gold">+ Add item</button>
                                    <button type="button" x-show="rows > 1" @click="rows--" class="inline-flex min-h-11 items-center text-sm font-bold text-zinc-500 dark:text-zinc-400 hover:text-red-700">Remove last item</button>
                                </div>
                            </fieldset>
                            <div class="grid gap-4 sm:grid-cols-3">
                                <label class="designer-label">Production days<input name="production_days" type="number" min="1" max="365" value="{{ old('production_days') }}" class="designer-input mt-2" required></label>
                                <label class="designer-label">Completion date<input name="expected_completion_date" type="date" min="{{ now()->toDateString() }}" value="{{ old('expected_completion_date') }}" class="designer-input mt-2"></label>
                                <label class="designer-label">Quote expires<input name="expires_at" type="date" min="{{ now()->addDay()->toDateString() }}" value="{{ old('expires_at') }}" class="designer-input mt-2" required></label>
                            </div>
                            <label class="designer-label">Notes<textarea name="notes" rows="3" maxlength="3000" class="designer-input mt-2" placeholder="Terms, fabric details, fitting allowance...">{{ old('notes') }}</textarea></label>
                            <button class="designer-button">Send quote</button>
                        </form>
                    </section>
                @endif

                @if($canProduce)
                    <section class="designer-panel overflow-hidden">
                        <div class="designer-panel-header"><h2 class="designer-section-title">Production update</h2></div>
                        <form method="POST" action="{{ route('designer.custom-requests.production-updates.store', $customRequest) }}" enctype="multipart/form-data" class="space-y-5 p-5 sm:p-6">
                            @csrf
                            <div class="grid gap-4 sm:grid-cols-2">
                                <label class="designer-label">Stage
                                    <select name="stage" class="designer-input mt-2">
                                        @foreach(\App\Enums\ProductionStage::cases() as $stage)
                                            <option value="{{ $stage->value }}" @selected(old('stage') === $stage->value)>{{ $stage->label() }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <label class="designer-label">Progress photo<input type="file" name="image" accept="image/*" class="designer-input mt-2"></label>
                            </div>
                            <label class="designer-label">Update<textarea name="message" rows="3" class="designer-input mt-2" placeholder="Tell the customer what has been completed" required>{{ old('message') }}</textarea></label>
                            <label class="flex items-center gap-2 text-sm text-zinc-600 dark:text-zinc-300"><input type="checkbox" name="customer_action_required" value="1" class="size-5 shrink-0 accent-asonex-emerald" @checked(old('customer_action_required'))> Customer action required</label>
                            <button class="designer-button">Share progress</button>
                        </form>
                    </section>

                    <section class="designer-panel overflow-hidden">
                        <div class="designer-panel-header"><h2 class="designer-section-title">Propose a fitting</h2></div>
                        <form method="POST" action="{{ route('designer.custom-requests.fittings.store', $customRequest) }}" class="grid gap-4 p-5 sm:grid-cols-2 sm:p-6">
                            @csrf
                            <label class="designer-label">Date and time<input type="datetime-local" name="scheduled_at" value="{{ old('scheduled_at') }}" class="designer-input mt-2" required></label>
                            <label class="designer-label">Mode
                                <select name="mode" class="designer-input mt-2">
                                    <option value="in_person" @selected(old('mode') === 'in_person')>In person</option>
                                    <option value="virtual" @selected(old('mode') === 'virtual')>Virtual</option>
                                </select>
                            </label>
                            <label class="designer-label sm:col-span-2">Address or meeting link<input name="address" value="{{ old('address') }}" class="designer-input mt-2"></label>
                            <label class="designer-label sm:col-span-2">Instructions<textarea name="instructions" rows="2" class="designer-input mt-2">{{ old('instructions') }}</textarea></label>
                            <button class="designer-button w-fit">Propose fitting</button>
                        </form>
                    </section>
                @endif
            </div>

            <aside class="space-y-6">
                @foreach($customRequest->fittingAppointments->where('status', \App\Enums\FittingStatus::RescheduleRequested)->sortByDesc('id') as $appointment)
                    <section class="rounded-[1.5rem] border border-amber-300 bg-amber-50 p-5">
                        <p class="text-xs font-extrabold uppercase tracking-wider text-amber-800">New fitting-time request</p>
                        <p class="mt-3 text-sm text-amber-950">The customer cannot attend {{ $appointment->scheduled_at->format('D, j M Y · g:i A') }}.</p>
                        <p class="mt-3 font-bold text-amber-950">Preferred: {{ $appointment->requested_scheduled_at?->format('D, j M Y · g:i A') }}</p>
                        @if($appointment->response_note)<p class="mt-2 text-sm leading-6 text-amber-900">{{ $appointment->response_note }}</p>@endif
                        <p class="mt-3 text-xs text-amber-800">Use “Propose a fitting” to confirm a new time. The previous proposal will be closed automatically.</p>
                    </section>
                @endforeach

                <section class="designer-panel p-5 sm:p-6">
                    <h2 class="designer-section-title">Decision</h2>
                    <p class="mt-2 text-sm text-zinc-500 dark:text-zinc-400">Current status: {{ $customRequest->status->label() }}</p>
                    @if($canStartReview)
                        <form method="POST" action="{{ route('designer.custom-requests.update', $customRequest) }}" class="mt-4">
                            @csrf @method('PATCH')
                            <input type="hidden" name="decision" value="review">
                            <button class="designer-button w-full">Start reviewing</button>
                        </form>
                    @endif
                    @if($canDecline)
                        <details class="mt-4 border-t border-asonex-gold/15 pt-4">
                            <summary class="cursor-pointer text-sm font-semibold text-red-700 dark:text-red-300">Decline this request</summary>
                            <form method="POST" action="{{ route('designer.custom-requests.update', $customRequest) }}" class="mt-4 space-y-3">
                                @csrf @method('PATCH')
                                <input type="hidden" name="decision" value="decline">
                                <label class="designer-label">Reason for declining<textarea name="reason" rows="2" maxlength="1000" required class="designer-input mt-2"></textarea></label>
                                <button class="designer-button-danger w-full">Decline request</button>
                            </form>
                        </details>
                    @endif
                    @if($customRequest->designerOrder)
                        <a href="{{ route('designer.orders.show', $customRequest->designerOrder->reference) }}" class="designer-button-outline mt-4 w-full">Open linked order <flux:icon.arrow-right class="size-4" /></a>
                    @endif
                </section>

                <section class="designer-panel p-5 sm:p-6">
                    <h2 class="designer-section-title">Conversation</h2>
                    <div class="mt-4 max-h-96 space-y-3 overflow-y-auto">
                        @forelse($customRequest->messages as $message)
                            <div @class(['rounded-2xl p-3.5 text-sm', 'ml-6 bg-asonex-emerald text-white' => $message->user_id === auth()->id(), 'mr-6 bg-asonex-ivory text-asonex-charcoal dark:bg-white/10 dark:text-white' => $message->user_id !== auth()->id()])>
                                <p class="font-semibold">{{ $message->user->name }}</p>
                                <p class="mt-1 whitespace-pre-line break-words leading-6 opacity-80">{{ $message->body }}</p>
                            </div>
                        @empty
                            <p class="text-sm text-zinc-500 dark:text-zinc-400">No messages yet. Ask the customer anything you need to know before quoting.</p>
                        @endforelse
                    </div>
                    <form method="POST" action="{{ route('custom-requests.messages.store', $customRequest) }}" class="mt-4 space-y-3">
                        @csrf
                        <textarea name="body" rows="3" required aria-label="Message the customer" class="designer-input" placeholder="Message the customer"></textarea>
                        <button class="designer-button w-full">Send message</button>
                    </form>
                </section>

                @if($customRequest->productionUpdates->isNotEmpty())
                    <section class="rounded-[1.5rem] bg-asonex-charcoal p-6 text-white">
                        <p class="designer-eyebrow">Timeline</p>
                        <div class="mt-5 space-y-4">
                            @foreach($customRequest->productionUpdates as $update)
                                <div class="border-l-2 border-asonex-gold pl-3">
                                    <p class="text-sm font-bold">{{ $update->stage->label() }}</p>
                                    <p class="mt-1 text-sm leading-6 text-white/65">{{ $update->message }}</p>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif
            </aside>
        </div>
    </div>
</x-layouts::app>
