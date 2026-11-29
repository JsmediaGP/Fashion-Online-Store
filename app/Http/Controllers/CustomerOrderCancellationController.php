<?php

namespace App\Http\Controllers;

use App\Enums\CancellationRequestStatus;
use App\Http\Requests\StoreOrderCancellationRequest;
use App\Models\DesignerOrder;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderCancellationService;
use Illuminate\Http\RedirectResponse;

class CustomerOrderCancellationController extends Controller
{
    public function __invoke(StoreOrderCancellationRequest $request, string $order, string $designerOrder, OrderCancellationService $service): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $parentOrder = Order::query()->whereBelongsTo($user)->where('order_number', $order)->firstOrFail();
        $designerOrderRecord = DesignerOrder::query()
            ->whereBelongsTo($parentOrder)
            ->where('reference', $designerOrder)
            ->firstOrFail();
        $cancellationRequest = $service->requestByCustomer($designerOrderRecord, $user, $request->validated('reason'));
        $message = $cancellationRequest->status === CancellationRequestStatus::CancelledNoRefund
            ? 'Your unpaid order has been cancelled.'
            : 'Your cancellation request has been submitted for review.';

        return back()->with('status', $message);
    }
}
