<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReportMissingDeliveryRequest;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderFulfilmentService;
use Illuminate\Http\RedirectResponse;

class CustomerMissingDeliveryController extends Controller
{
    public function __invoke(
        ReportMissingDeliveryRequest $request,
        string $order,
        string $designerOrder,
        OrderFulfilmentService $fulfilment,
    ): RedirectResponse {
        /** @var User $user */
        $user = $request->user();
        $customerOrder = Order::query()
            ->whereBelongsTo($user)
            ->where('order_number', $order)
            ->firstOrFail();
        $assignedOrder = $customerOrder->designerOrders()
            ->where('reference', $designerOrder)
            ->firstOrFail();

        $fulfilment->reportNotReceived($assignedOrder, $user, $request->string('not_received_note')->toString());

        return to_route('account.orders.show', $customerOrder->order_number)
            ->with('status', 'Thanks for telling us. The order will not be confirmed while our team checks the delivery.');
    }
}
