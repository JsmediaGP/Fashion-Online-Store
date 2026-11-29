<x-layouts::app title="Cancellations and refunds">
    <div class="mx-auto w-full max-w-7xl space-y-6 px-4 py-8 sm:px-6">
        <header class="rounded-3xl bg-asonex-emerald p-7 text-white sm:p-8">
            <p class="text-xs font-extrabold uppercase tracking-[.18em] text-asonex-gold">Operations</p>
            <h1 class="mt-2 font-display text-3xl font-semibold sm:text-4xl">Cancellations and refunds</h1>
            <p class="mt-3 max-w-2xl text-sm leading-6 text-white/70">Review paid cancellation requests, record policy decisions and close confirmed refunds without losing the original payment history.</p>
        </header>

        @if(session('status'))<div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="rounded-xl bg-red-50 px-4 py-3 text-sm font-semibold text-red-800">{{ $errors->first() }}</div>@endif

        <nav class="flex gap-2 overflow-x-auto pb-1 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
            <a href="{{ route('admin.cancellation-requests.index') }}" class="shrink-0 rounded-full px-4 py-2 text-sm font-bold {{ $selectedStatus ? 'bg-white text-zinc-600' : 'bg-asonex-emerald text-white' }}">All</a>
            @foreach(\App\Enums\CancellationRequestStatus::cases() as $status)
                <a href="{{ route('admin.cancellation-requests.index', ['status' => $status->value]) }}" class="shrink-0 rounded-full px-4 py-2 text-sm font-bold {{ $selectedStatus === $status ? 'bg-asonex-emerald text-white' : 'bg-white text-zinc-600' }}">{{ $status->label() }} <span class="ml-1 opacity-60">{{ $statusCounts[$status->value] ?? 0 }}</span></a>
            @endforeach
        </nav>

        <section class="space-y-4">
            @forelse($cancellationRequests as $case)
                <article class="rounded-3xl border border-zinc-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-full bg-asonex-wine/10 px-3 py-1 text-xs font-extrabold text-asonex-wine">{{ $case->status->label() }}</span>
                                <span class="text-xs font-bold text-zinc-400">Case #{{ $case->id }}</span>
                            </div>
                            <h2 class="mt-3 font-display text-xl font-semibold">{{ $case->designerOrder->reference }} · {{ $case->designerOrder->designer_brand_name }}</h2>
                            <p class="mt-1 text-sm text-zinc-500">{{ $case->order->user?->name ?? $case->order->contact_name }} · {{ $case->requester->label() }} request · {{ $case->created_at->format('d M Y, g:i A') }}</p>
                            <p class="mt-4 max-w-3xl text-sm leading-6 text-zinc-700">{{ $case->reason }}</p>
                            <dl class="mt-5 grid gap-3 text-sm sm:grid-cols-3">
                                <div class="rounded-xl bg-zinc-50 p-3"><dt class="text-xs text-zinc-400">Eligibility</dt><dd class="mt-1 font-bold">{{ $case->eligibility->label() }}</dd></div>
                                <div class="rounded-xl bg-zinc-50 p-3"><dt class="text-xs text-zinc-400">Order value</dt><dd class="mt-1 font-bold">{{ $case->designerOrder->formattedTotal() }}</dd></div>
                                <div class="rounded-xl bg-zinc-50 p-3"><dt class="text-xs text-zinc-400">Refund recorded</dt><dd class="mt-1 font-bold">{{ $case->formattedRefundAmount() ?? 'Not decided' }}</dd></div>
                            </dl>
                            @if($case->resolution_note)<p class="mt-4 rounded-xl bg-asonex-ivory p-3 text-sm text-black/60"><strong>Operations note:</strong> {{ $case->resolution_note }}</p>@endif
                        </div>

                        <div class="w-full shrink-0 lg:w-80">
                            @if($case->status === \App\Enums\CancellationRequestStatus::PendingReview)
                                <form method="POST" action="{{ route('admin.cancellation-requests.update', $case) }}" class="space-y-3 rounded-2xl border border-zinc-200 p-4">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="action" value="approve">
                                    @if($case->eligibility === \App\Enums\CancellationEligibility::ManualReview)
                                        <label class="block text-xs font-bold text-zinc-600">Approved refund (₦)<input type="number" name="refund_amount" min="0" max="{{ $case->designerOrder->total_minor / 100 }}" step="0.01" required class="mt-2 w-full rounded-xl border-zinc-200"></label>
                                    @endif
                                    <textarea name="resolution_note" rows="3" maxlength="2000" class="w-full rounded-xl border-zinc-200 text-sm" placeholder="Decision note (optional)"></textarea>
                                    <button class="w-full rounded-xl bg-asonex-emerald px-4 py-3 text-sm font-bold text-white">Approve cancellation</button>
                                </form>
                                <details class="mt-3 rounded-2xl border border-red-200 p-4">
                                    <summary class="cursor-pointer text-sm font-bold text-red-700">Reject request</summary>
                                    <form method="POST" action="{{ route('admin.cancellation-requests.update', $case) }}" class="mt-3 space-y-3">@csrf @method('PATCH')<input type="hidden" name="action" value="reject"><textarea name="resolution_note" rows="3" required maxlength="2000" class="w-full rounded-xl border-red-200 text-sm" placeholder="Explain the rejection"></textarea><button class="w-full rounded-xl border border-red-300 px-4 py-2.5 text-sm font-bold text-red-700">Confirm rejection</button></form>
                                </details>
                            @elseif($case->status === \App\Enums\CancellationRequestStatus::RefundPending)
                                <form method="POST" action="{{ route('admin.cancellation-requests.update', $case) }}" class="space-y-3 rounded-2xl border border-amber-200 bg-amber-50 p-4">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="action" value="mark_refunded">
                                    <p class="text-sm font-bold text-amber-950">Refund due: {{ $case->formattedRefundAmount() }}</p>
                                    <input name="refund_reference" required maxlength="120" class="w-full rounded-xl border-amber-200 text-sm" placeholder="Paystack or bank refund reference">
                                    <textarea name="resolution_note" rows="2" maxlength="2000" class="w-full rounded-xl border-amber-200 text-sm" placeholder="Refund note (optional)"></textarea>
                                    <button class="w-full rounded-xl bg-asonex-charcoal px-4 py-3 text-sm font-bold text-white">Mark refund completed</button>
                                </form>
                            @else
                                <div class="rounded-2xl bg-zinc-50 p-4 text-sm text-zinc-600">This case is closed. No further action is required.</div>
                            @endif
                        </div>
                    </div>
                </article>
            @empty
                <div class="rounded-3xl bg-white px-6 py-16 text-center text-zinc-500">No cancellation cases match this filter.</div>
            @endforelse
        </section>

        @if($cancellationRequests->hasPages())<div>{{ $cancellationRequests->links() }}</div>@endif
    </div>
</x-layouts::app>
