<x-layouts::app title="Cancellations and refunds">
    <div class="designer-page">
        <header class="designer-page-header">
            <p class="designer-eyebrow">Operations</p>
            <h1 class="designer-page-title">Cancellations and refunds</h1>
            <p class="designer-page-copy">Review paid cancellation requests, record policy decisions and close confirmed refunds without losing the original payment history.</p>
        </header>

        @if(session('status'))<div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="rounded-xl bg-red-50 px-4 py-3 text-sm font-semibold text-red-800">{{ $errors->first() }}</div>@endif

        <nav data-scroll-fade aria-label="Filter cancellation cases" class="designer-panel flex gap-1 overflow-x-auto p-2 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
            <a href="{{ route('admin.cancellation-requests.index') }}" class="designer-filter-pill {{ $selectedStatus ? '' : 'designer-filter-pill-active' }}">All</a>
            @foreach(\App\Enums\CancellationRequestStatus::cases() as $status)
                <a href="{{ route('admin.cancellation-requests.index', ['status' => $status->value]) }}" class="designer-filter-pill {{ $selectedStatus === $status ? 'designer-filter-pill-active' : '' }}">{{ $status->label() }} <span class="ml-1 opacity-60">{{ $statusCounts[$status->value] ?? 0 }}</span></a>
            @endforeach
        </nav>

        <section class="space-y-4">
            @forelse($cancellationRequests as $case)
                <article class="designer-panel p-5 sm:p-6">
                    <div class="flex flex-col gap-5 xl:flex-row xl:items-start xl:justify-between">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-full bg-asonex-wine/10 px-3 py-1 text-xs font-extrabold text-asonex-wine dark:bg-white/10 dark:text-asonex-gold">{{ $case->status->label() }}</span>
                                <span class="text-xs font-bold text-zinc-500 dark:text-zinc-400">Case #{{ $case->id }}</span>
                            </div>
                            <h2 class="designer-section-title mt-3 !text-xl">{{ $case->designerOrder->reference }} · {{ $case->designerOrder->designer_brand_name }}</h2>
                            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ $case->order->user?->name ?? $case->order->contact_name }} · {{ $case->requester->label() }} request · {{ $case->created_at->format('d M Y, g:i A') }}</p>
                            <p class="mt-4 max-w-3xl text-sm leading-6 text-zinc-700 dark:text-zinc-300">{{ $case->reason }}</p>
                            <dl class="mt-5 grid gap-3 text-sm sm:grid-cols-3">
                                <div class="rounded-xl bg-asonex-ivory/70 p-3 dark:bg-white/5"><dt class="text-xs text-zinc-500 dark:text-zinc-400">Eligibility</dt><dd class="mt-1 font-bold text-asonex-charcoal dark:text-white">{{ $case->eligibility->label() }}</dd></div>
                                <div class="rounded-xl bg-asonex-ivory/70 p-3 dark:bg-white/5"><dt class="text-xs text-zinc-500 dark:text-zinc-400">Order value</dt><dd class="mt-1 font-bold text-asonex-charcoal dark:text-white">{{ $case->designerOrder->formattedTotal() }}</dd></div>
                                <div class="rounded-xl bg-asonex-ivory/70 p-3 dark:bg-white/5"><dt class="text-xs text-zinc-500 dark:text-zinc-400">Refund recorded</dt><dd class="mt-1 font-bold text-asonex-charcoal dark:text-white">{{ $case->formattedRefundAmount() ?? 'Not decided' }}</dd></div>
                            </dl>
                            @if($case->resolution_note)<p class="designer-notice mt-4"><strong>Operations note:</strong> {{ $case->resolution_note }}</p>@endif
                        </div>

                        <div class="w-full shrink-0 xl:w-80">
                            @if($case->status === \App\Enums\CancellationRequestStatus::PendingReview)
                                <form method="POST" action="{{ route('admin.cancellation-requests.update', $case) }}" class="space-y-3 rounded-2xl border border-asonex-gold/20 p-4 dark:border-white/10">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="action" value="approve">
                                    @if($case->eligibility === \App\Enums\CancellationEligibility::ManualReview)
                                        <label class="designer-label">Approved refund (₦)<input type="number" name="refund_amount" min="0" max="{{ $case->designerOrder->total_minor / 100 }}" step="0.01" required class="mt-2 designer-input"></label>
                                    @endif
                                    <textarea name="resolution_note" aria-label="Decision note" rows="3" maxlength="2000" class="designer-input" placeholder="Decision note (optional)"></textarea>
                                    <button class="designer-button w-full">Approve cancellation</button>
                                </form>
                                <details class="mt-3 rounded-2xl border border-red-200 p-4 dark:border-red-900">
                                    <summary class="cursor-pointer text-sm font-bold text-red-700 dark:text-red-300">Reject request</summary>
                                    <form method="POST" action="{{ route('admin.cancellation-requests.update', $case) }}" class="mt-3 space-y-3">@csrf @method('PATCH')<input type="hidden" name="action" value="reject"><textarea name="resolution_note" aria-label="Reason for rejecting" rows="3" required maxlength="2000" class="designer-input" placeholder="Explain the rejection"></textarea><button class="designer-button-danger w-full">Confirm rejection</button></form>
                                </details>
                            @elseif($case->status === \App\Enums\CancellationRequestStatus::RefundPending && auth()->user()->cannot('record-refunds'))
                                <div class="designer-notice">Refund due: {{ $case->formattedRefundAmount() }}. An administrator will record it.</div>
                            @elseif($case->status === \App\Enums\CancellationRequestStatus::RefundPending)
                                <div class="mb-3 space-y-3 rounded-2xl border border-asonex-gold/40 bg-asonex-gold/10 p-4">
                                    <p class="text-sm font-bold text-asonex-charcoal dark:text-white">Refund due: {{ $case->formattedRefundAmount() }}</p>
                                    @include('admin.partials.send-refund', ['case' => $case, 'action' => route('admin.cancellation-requests.refund', $case)])
                                </div>
                                <details class="rounded-2xl border border-asonex-gold/20 p-4"><summary class="cursor-pointer text-sm font-semibold">Already refunded another way?</summary>
                                <form method="POST" action="{{ route('admin.cancellation-requests.update', $case) }}" class="mt-3 space-y-3">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="action" value="mark_refunded">
                                    <input name="refund_reference" aria-label="Refund reference" required maxlength="120" class="designer-input" placeholder="Paystack or bank refund reference">
                                    <textarea name="resolution_note" aria-label="Refund note" rows="2" maxlength="2000" class="designer-input" placeholder="Refund note (optional)"></textarea>
                                    <button class="designer-button-outline w-full">Mark refund completed</button>
                                </form></details>
                            @else
                                <div class="designer-notice">This case is closed. No further action is required.</div>
                            @endif
                        </div>
                    </div>
                </article>
            @empty
                <div class="designer-panel px-6 py-16 text-center text-zinc-500 dark:text-zinc-400">No cancellation cases match this filter.</div>
            @endforelse
        </section>

        @if($cancellationRequests->hasPages())<div>{{ $cancellationRequests->links() }}</div>@endif
    </div>
</x-layouts::app>
