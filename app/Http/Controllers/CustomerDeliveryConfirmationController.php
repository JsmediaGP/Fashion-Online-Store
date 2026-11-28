<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\User;
use App\Services\AuthenticationRedirector;
use App\Services\OrderFulfilmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CustomerDeliveryConfirmationController extends Controller
{
    public function __invoke(
        Request $request,
        string $order,
        string $designerOrder,
        AuthenticationRedirector $redirector,
        OrderFulfilmentService $fulfilment,
    ): RedirectResponse {
        /** @var User $user */
        $user = $request->user();

        if (! $redirector->usesMarketplace($user)) {
            abort(403);
        }

        $customerOrder = Order::query()
            ->whereBelongsTo($user)
            ->where('order_number', $order)
            ->firstOrFail();
        $assignedOrder = $customerOrder->designerOrders()
            ->where('reference', $designerOrder)
            ->firstOrFail();

        $fulfilment->confirmByCustomer($assignedOrder, $user);

        return to_route('account.orders.show', $customerOrder->order_number)
            ->with('status', 'Delivery confirmed. You can now rate the designer.');
    }
}
