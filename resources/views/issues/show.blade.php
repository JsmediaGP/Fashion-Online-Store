@php
    use App\Enums\IssueParty;
    use App\Enums\IssueRemedy;
    use App\Enums\IssueStatus;
    use App\Models\OrderIssue;

    $status = $issue->status;
    $designerPays = $issue->responsible_party === IssueParty::Designer;
@endphp

<x-layouts::account :title="'Case '.$issue->reference">
    @php($usesMarketplace = app(\App\Services\AuthenticationRedirector::class)->usesMarketplace(auth()->user()))
    <div @class(['designer-page' => ! $usesMarketplace, 'space-y-5' => $usesMarketplace])>
        <header class="designer-page-header">
            <a href="{{ route('issues.index') }}" class="designer-back-link"><flux:icon.arrow-left class="size-4" /> {{ $isStaff ? 'Disputes' : 'Returns and problems' }}</a>
            <div class="mt-4 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="min-w-0">
                    <p class="designer-eyebrow">{{ $issue->reference }}</p>
                    <h1 class="designer-page-title break-words !text-2xl sm:!text-3xl">{{ $issue->reason->label() }}</h1>
                    <p class="designer-page-copy">{{ $issue->item?->product_name ?? 'Whole order' }} · {{ $issue->designerOrder->designer_brand_name }} · {{ $issue->designerOrder->reference }}</p>
                    @if ($issue->reported_after_window)<p class="mt-2 inline-flex rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-900">Reported after the usual period: hidden fault</p>@endif
                </div>
                <span class="designer-pill w-fit shrink-0">{{ $status->label() }}</span>
            </div>
        </header>

        @if (session('status'))<div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-200">{{ session('status') }}</div>@endif
        @if ($errors->any())<div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-800 dark:border-red-900 dark:bg-red-950/40 dark:text-red-200">{{ $errors->first() }}</div>@endif

        <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_21rem]">
            <div class="min-w-0 space-y-6">
                @php($hasAction = ($isCustomer && in_array($status, [IssueStatus::AwaitingReturn, IssueStatus::AwaitingFeeAcceptance, IssueStatus::AlterationReturned], true)) || ($isDesigner && in_array($status, [IssueStatus::AwaitingDesigner, IssueStatus::ReturnInTransit, IssueStatus::InAlteration], true)) || ($isStaff && in_array($status, [IssueStatus::UnderReview, IssueStatus::RefundPending], true)))
                @if ($hasAction)
                    <section class="designer-panel border-asonex-gold/60 p-5 sm:p-6">
                        <p class="designer-eyebrow !text-asonex-wine dark:!text-asonex-gold">Your next step</p>
                        @if ($isDesigner && $status === IssueStatus::AwaitingDesigner)
                            <h2 class="designer-section-title mt-1">Respond to this report</h2>
                            <p class="mt-2 text-sm leading-6 text-zinc-600 dark:text-zinc-300">{{ $issue->reason->explanation() }} If you disagree, Asonex will decide.</p>
                            <form method="POST" action="{{ route('issues.respond', $issue) }}" class="mt-5 space-y-4">
                                @csrf
                                <input type="hidden" name="decision" value="accept">
                                @if ($issue->remedy === IssueRemedy::PaidAlteration)<label class="designer-label">Alteration price (₦)<input type="number" name="alteration_fee" min="100" step="0.01" required class="designer-input mt-2"></label>@endif
                                <label class="designer-label">Message to the customer <span class="font-normal text-zinc-500 dark:text-zinc-400">(optional)</span><textarea name="note" rows="2" maxlength="2000" class="designer-input mt-2"></textarea></label>
                                <button class="designer-button">{{ $issue->remedy === IssueRemedy::PaidAlteration ? 'Offer alteration' : 'Accept: '.strtolower($issue->remedy->label()) }}</button>
                            </form>
                            <details class="mt-5 border-t border-asonex-gold/15 pt-4">
                                <summary class="cursor-pointer text-sm font-semibold text-red-700 dark:text-red-300">I disagree with this report</summary>
                                <form method="POST" action="{{ route('issues.respond', $issue) }}" class="mt-4 space-y-3">
                                    @csrf
                                    <input type="hidden" name="decision" value="dispute">
                                    <label class="designer-label">Explain why<textarea name="note" rows="3" maxlength="2000" required class="designer-input mt-2"></textarea></label>
                                    <button class="designer-button-danger">Ask Asonex to decide</button>
                                </form>
                            </details>
                        @elseif ($isCustomer && $status === IssueStatus::AwaitingReturn)
                            <h2 class="designer-section-title mt-1">Send the item back</h2>
                            <p class="mt-2 text-sm leading-6 text-zinc-600 dark:text-zinc-300">{{ $designerPays ? 'Pay for delivery and upload the receipt. The cost is added to what you are owed.' : 'You pay for return delivery. The item must be unworn.' }}</p>
                            @if ($issue->designerOrder->designerProfile?->pickup_address)<p class="designer-notice mt-4">Return to: {{ $issue->designerOrder->designerProfile->brand_name }}, {{ $issue->designerOrder->designerProfile->pickup_address }}</p>@endif
                            <form method="POST" action="{{ route('issues.return', $issue) }}" enctype="multipart/form-data" class="mt-5 grid gap-4 sm:grid-cols-2">
                                @csrf
                                <label class="designer-label">Delivery company<input name="provider" maxlength="120" value="{{ old('provider') }}" required class="designer-input mt-2"></label>
                                <label class="designer-label">Tracking or waybill number<input name="tracking" maxlength="120" value="{{ old('tracking') }}" required class="designer-input mt-2"></label>
                                @if ($designerPays)
                                    <label class="designer-label">Delivery cost (₦)<input type="number" name="cost" min="0" max="100000" step="0.01" value="{{ old('cost') }}" class="designer-input mt-2"></label>
                                    <label class="designer-label">Receipt<input type="file" name="receipt" accept="image/jpeg,image/png,image/webp,application/pdf" class="designer-input mt-2"></label>
                                @endif
                                <button class="designer-button w-fit">I have sent it</button>
                            </form>
                        @elseif ($isDesigner && $status === IssueStatus::ReturnInTransit)
                            <h2 class="designer-section-title mt-1">Has the item arrived?</h2>
                            <form method="POST" action="{{ route('issues.receive', $issue) }}" class="mt-4 space-y-4">
                                @csrf
                                <input type="hidden" name="decision" value="accept">
                                @if ($issue->remedy === IssueRemedy::Refund && $issue->designerOrder->items->whereNotNull('product_variant_id')->isNotEmpty())<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="restock" value="1" class="size-5 shrink-0 accent-asonex-emerald"> It can be sold again, so return it to stock</label>@endif
                                <button class="designer-button">Yes, received in the expected condition</button>
                            </form>
                            <details class="mt-5 border-t border-asonex-gold/15 pt-4">
                                <summary class="cursor-pointer text-sm font-semibold text-red-700 dark:text-red-300">There is a problem with the return</summary>
                                <form method="POST" action="{{ route('issues.receive', $issue) }}" class="mt-4 space-y-3">
                                    @csrf
                                    <input type="hidden" name="decision" value="contest">
                                    <label class="designer-label">What is wrong?<textarea name="note" rows="3" maxlength="2000" required class="designer-input mt-2"></textarea></label>
                                    <button class="designer-button-danger">Ask Asonex to decide</button>
                                </form>
                            </details>
                        @elseif ($isDesigner && $status === IssueStatus::InAlteration)
                            <h2 class="designer-section-title mt-1">Send the altered item back</h2>
                            <form method="POST" action="{{ route('issues.altered', $issue) }}" class="mt-4 space-y-4">
                                @csrf
                                <label class="designer-label">What you changed and how it was sent<textarea name="note" rows="3" maxlength="2000" required class="designer-input mt-2" placeholder="For example: waist taken in, sent with GIG Logistics, waybill 12345"></textarea></label>
                                <button class="designer-button">I have sent it</button>
                            </form>
                        @elseif ($isCustomer && $status === IssueStatus::AlterationReturned)
                            <h2 class="designer-section-title mt-1">Is it fixed?</h2>
                            <form method="POST" action="{{ route('issues.confirm-alteration', $issue) }}" class="mt-4">@csrf<input type="hidden" name="decision" value="fixed"><button class="designer-button">Yes, I am happy with it</button></form>
                            <details class="mt-5 border-t border-asonex-gold/15 pt-4">
                                <summary class="cursor-pointer text-sm font-semibold text-red-700 dark:text-red-300">No, there is still a problem</summary>
                                <form method="POST" action="{{ route('issues.confirm-alteration', $issue) }}" class="mt-4 space-y-3">
                                    @csrf
                                    <input type="hidden" name="decision" value="not_fixed">
                                    <label class="designer-label">What is still wrong?<textarea name="note" rows="3" maxlength="2000" required class="designer-input mt-2"></textarea></label>
                                    <button class="designer-button-danger">Ask Asonex to decide</button>
                                </form>
                            </details>
                        @elseif ($isCustomer && $status === IssueStatus::AwaitingFeeAcceptance)
                            <h2 class="designer-section-title mt-1">Alteration price: {{ OrderIssue::formatMinor($issue->alteration_fee_minor) }}</h2>
                            <p class="mt-2 text-sm leading-6 text-zinc-600 dark:text-zinc-300">Accepting creates a new order for the alteration, which you pay for as usual.</p>
                            <form method="POST" action="{{ route('issues.accept-fee', $issue) }}" class="mt-4">@csrf<button class="designer-button">Accept and create order</button></form>
                        @elseif ($isStaff && $status === IssueStatus::UnderReview)
                            <h2 class="designer-section-title mt-1">Decide this case</h2>
                            <form method="POST" action="{{ route('issues.decide', $issue) }}" class="mt-5 grid gap-4 sm:grid-cols-2" x-data="{ outcome: @js(old('outcome', $issue->remedy->value)) }">
                                @csrf
                                <label class="designer-label">Outcome
                                    <select name="outcome" x-model="outcome" class="designer-input mt-2">
                                        @foreach (IssueRemedy::cases() as $remedy)<option value="{{ $remedy->value }}">{{ $remedy->label() }}</option>@endforeach
                                        <option value="reject">Do not approve</option>
                                    </select>
                                </label>
                                <label class="designer-label" x-show="outcome !== 'reject'">Who is responsible?
                                    <select name="responsible_party" class="designer-input mt-2">@foreach (IssueParty::cases() as $party)<option value="{{ $party->value }}" @selected($issue->responsible_party === $party)>{{ $party->label() }}</option>@endforeach</select>
                                </label>
                                <label class="designer-label" x-show="outcome === 'refund'">Refund amount (₦)<input type="number" name="refund_amount" min="0.01" step="0.01" max="{{ $issue->designerOrder->total_minor / 100 }}" value="{{ old('refund_amount', number_format(($issue->refund_amount_minor ?? $issue->designerOrder->total_minor) / 100, 2, '.', '')) }}" class="designer-input mt-2"></label>
                                <label class="flex items-center gap-2 text-sm sm:mt-8" x-show="outcome === 'refund'"><input type="checkbox" name="requires_return" value="1" class="size-5 shrink-0 accent-asonex-emerald"> The customer must return the item first</label>
                                <label class="designer-label" x-show="outcome === 'paid_alteration'">Alteration price (₦)<input type="number" name="alteration_fee" min="100" step="0.01" x-bind:disabled="outcome !== 'paid_alteration'" class="designer-input mt-2"></label>
                                <label class="designer-label sm:col-span-2">Reason for the decision<textarea name="note" rows="3" minlength="10" maxlength="2000" required class="designer-input mt-2">{{ old('note') }}</textarea><span class="mt-1 block text-xs font-normal text-zinc-500 dark:text-zinc-400">The customer and designer will both see this.</span></label>
                                <button class="designer-button w-fit">Record decision</button>
                            </form>
                        @elseif ($isStaff && $status === IssueStatus::RefundPending)
                            <h2 class="designer-section-title mt-1">Refund due: {{ OrderIssue::formatMinor($issue->amountDueMinor()) }}</h2>
                            @can('record-refunds')
                                <div class="mt-4 space-y-3">@include('admin.partials.send-refund', ['case' => $issue, 'action' => route('admin.issues.refund', $issue)])</div>
                                <details class="mt-5 border-t border-asonex-gold/15 pt-4"><summary class="cursor-pointer text-sm font-semibold">Already refunded another way?</summary>
                                    <form method="POST" action="{{ route('issues.refund', $issue) }}" class="mt-4 space-y-4">@csrf<label class="designer-label">Refund reference<input name="refund_reference" maxlength="120" required class="designer-input mt-2"></label><button class="designer-button-outline">Record completed refund</button></form>
                                </details>
                            @else
                                <p class="designer-notice mt-4">An administrator will record this refund.</p>
                            @endcan
                        @endif
                    </section>
                @endif

                <section class="designer-panel p-5 sm:p-6">
                    <h2 class="designer-section-title">Report</h2>
                    <p class="mt-3 whitespace-pre-line break-words leading-7 text-zinc-600 dark:text-zinc-300">{{ $issue->description }}</p>
                    @if ($issue->attachments->isNotEmpty())
                        <div class="mt-5 flex flex-wrap gap-2">
                            @foreach ($issue->attachments as $attachment)<a href="{{ route('issue-attachments.show', $attachment) }}" class="designer-button-outline"><flux:icon.arrow-down-tray class="size-4" /> {{ $attachment->kind === 'return_receipt' ? 'Return receipt' : 'Photo '.$loop->iteration }}</a>@endforeach
                        </div>
                    @endif
                    @if ($issue->designer_response)<div class="designer-notice mt-5"><strong class="block">Designer’s response</strong>{{ $issue->designer_response }}</div>@endif
                    @if ($issue->decision_note)<div class="designer-notice mt-3"><strong class="block">Asonex decision</strong>{{ $issue->decision_note }}</div>@endif
                    @if ($isStaff)@foreach ($issue->refunds as $refund)<p class="mt-3 text-sm">Refund {{ $refund->reference }}: {{ $refund->status->label() }}, {{ OrderIssue::formatMinor($refund->amount_minor) }}@if ($refund->bank_transfer_minor > 0) · {{ OrderIssue::formatMinor($refund->bank_transfer_minor) }} to send by bank transfer @endif</p>@endforeach @endif
                    @if ($issue->alterationDesignerOrder)<p class="mt-4 text-sm">The paid alteration continues as order <strong>{{ $issue->alterationDesignerOrder->order->order_number }}</strong>.</p>@endif
                </section>

                <section class="designer-panel p-5 sm:p-6">
                    <h2 class="designer-section-title">Conversation</h2>
                    <div class="mt-4 space-y-3">
                        @forelse ($issue->messages as $message)
                            <div @class(['rounded-2xl p-4 text-sm', 'border border-dashed border-asonex-wine/40 bg-asonex-wine/5 dark:border-asonex-gold/40 dark:bg-asonex-gold/5' => $message->is_internal, 'bg-asonex-emerald text-white ml-6' => ! $message->is_internal && $message->user_id === auth()->id(), 'bg-asonex-ivory mr-6 dark:bg-white/10' => ! $message->is_internal && $message->user_id !== auth()->id()])>
                                <p class="font-semibold">{{ $message->user?->name ?? 'Deleted account' }}@if ($message->is_internal) · Internal note @elseif ($message->user?->canReviewDesignerApplications()) · Asonex @endif</p>
                                <p class="mt-1 whitespace-pre-line break-words leading-6 opacity-85">{{ $message->body }}</p>
                            </div>
                        @empty
                            <p class="text-sm text-zinc-500 dark:text-zinc-400">No messages yet.</p>
                        @endforelse
                    </div>
                    @if ($status->isOpen() || $isStaff)
                        <form method="POST" action="{{ route('issues.messages.store', $issue) }}" class="mt-5 space-y-3">
                            @csrf
                            <textarea name="body" rows="3" maxlength="2000" required aria-label="Message" class="designer-input" placeholder="Write a message"></textarea>
                            @if ($isStaff)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="internal" value="1" class="size-5 shrink-0 accent-asonex-emerald" @checked(! $status->isOpen())> Internal note, hidden from the customer and designer</label>@endif
                            <button class="designer-button">Send</button>
                        </form>
                    @endif
                </section>
            </div>

            <aside class="space-y-6">
                <section class="designer-panel p-5 text-sm sm:p-6">
                    <h2 class="designer-section-title !text-xl">Summary</h2>
                    <dl class="mt-4 space-y-3">
                        <div class="flex justify-between gap-4"><dt class="text-zinc-500 dark:text-zinc-400">Solution</dt><dd class="text-right font-semibold">{{ $issue->remedy->label() }}</dd></div>
                        <div class="flex justify-between gap-4"><dt class="text-zinc-500 dark:text-zinc-400">Who pays</dt><dd class="text-right font-semibold">{{ $issue->responsible_party->label() }}</dd></div>
                        @if ($issue->remedy === IssueRemedy::Refund && $issue->refund_amount_minor)<div class="flex justify-between gap-4"><dt class="text-zinc-500 dark:text-zinc-400">Refund</dt><dd class="text-right font-semibold">{{ OrderIssue::formatMinor($issue->refund_amount_minor) }}</dd></div>@endif
                        @if ($issue->remedy === IssueRemedy::Refund && $issue->platform_fee_refund_minor > 0)<div class="flex justify-between gap-4"><dt class="text-zinc-500 dark:text-zinc-400">Platform fee refund</dt><dd class="text-right font-semibold">{{ OrderIssue::formatMinor($issue->platform_fee_refund_minor) }}</dd></div>@endif
                        @if ($issue->return_cost_minor > 0)<div class="flex justify-between gap-4"><dt class="text-zinc-500 dark:text-zinc-400">Return delivery</dt><dd class="text-right font-semibold">{{ OrderIssue::formatMinor($issue->return_cost_minor) }}</dd></div>@endif
                        @if ($issue->return_tracking)<div class="flex justify-between gap-4"><dt class="text-zinc-500 dark:text-zinc-400">Return tracking</dt><dd class="break-all text-right font-semibold">{{ $issue->return_provider }} {{ $issue->return_tracking }}</dd></div>@endif
                        @if ($issue->due_at)<div class="flex justify-between gap-4"><dt class="text-zinc-500 dark:text-zinc-400">Next deadline</dt><dd class="text-right font-semibold">{{ $issue->due_at->format('d M, g:i A') }}</dd></div>@endif
                        @if ($isStaff || $isDesigner)<div class="flex justify-between gap-4"><dt class="text-zinc-500 dark:text-zinc-400">Payout</dt><dd class="text-right font-semibold">{{ $issue->designerOrder->payout_status?->label() }}</dd></div>@endif
                    </dl>
                    @if ($isStaff)<a href="{{ route('admin.orders.show', $issue->order) }}" class="designer-button-outline mt-5 w-full">Open order</a>
                    @elseif ($isCustomer)<a href="{{ route('account.orders.show', $issue->order->order_number) }}" class="designer-button-outline mt-5 w-full">Open order</a>
                    @elseif ($isDesigner)<a href="{{ route('designer.orders.show', $issue->designerOrder->reference) }}" class="designer-button-outline mt-5 w-full">Open order</a>@endif
                    @if ($isCustomer && $issue->return_tracking === null && in_array($status, [IssueStatus::AwaitingDesigner, IssueStatus::UnderReview, IssueStatus::AwaitingReturn, IssueStatus::AwaitingFeeAcceptance], true))
                        <form method="POST" action="{{ route('issues.withdraw', $issue) }}" class="mt-3" onsubmit="return confirm('Close this report? You may not be able to open it again.')">@csrf<button class="designer-button-danger w-full">Withdraw report</button></form>
                    @endif
                </section>
                @if ($timeline->isNotEmpty())
                <section class="rounded-[1.5rem] bg-asonex-charcoal p-6 text-white">
                    <p class="designer-eyebrow">Timeline</p>
                    <ol class="mt-4 space-y-4">
                        @foreach ($timeline as $event)
                            <li class="border-l-2 border-asonex-gold pl-3"><p class="text-sm font-semibold">{{ str($event->event)->after('order_issue.')->replace('_', ' ')->ucfirst() }}</p><time class="text-xs text-white/65" datetime="{{ $event->created_at->toIso8601String() }}">{{ $event->created_at->format('d M, g:i A') }}</time></li>
                        @endforeach
                    </ol>
                </section>
                @endif
            </aside>
        </div>
    </div>
</x-layouts::account>
