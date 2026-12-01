@php($processingRefund = $case->refunds->firstWhere('status', \App\Enums\RefundStatus::Processing))
@php($failedRefund = $case->refunds->where('status', \App\Enums\RefundStatus::Failed)->last())

@if (config('marketplace.transfer_driver') !== 'paystack')<p class="text-xs leading-5 text-zinc-600 dark:text-zinc-300">Refunds are simulated. No money moves, and the response is written to the payments log.</p>@endif
@if ($processingRefund)
    <p class="text-sm font-semibold">Refund {{ $processingRefund->reference }} is being processed. {{ $processingRefund->note }}</p>
    <form method="POST" action="{{ route('admin.refunds.check', $processingRefund) }}">@csrf<button class="designer-button-outline w-full">Check status</button></form>
@else
    @if ($failedRefund)<p class="text-sm text-red-700 dark:text-red-300">Last attempt failed. {{ $failedRefund->note }}</p>@endif
    <form method="POST" action="{{ $action }}" onsubmit="return confirm('Send this refund to the customer?')">@csrf<button class="designer-button w-full">Send refund</button></form>
@endif
