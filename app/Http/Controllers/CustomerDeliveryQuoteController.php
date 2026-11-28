<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\User;
use App\Services\AuthenticationRedirector;
use App\Services\DeliveryQuoteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CustomerDeliveryQuoteController extends Controller
{
    public function __invoke(
        Request $request,
        string $order,
        int $deliveryQuote,
        AuthenticationRedirector $redirector,
        DeliveryQuoteService $quotes,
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
        $quote = $customerOrder->designerOrders()
            ->whereHas('deliveryQuote', fn ($query) => $query->whereKey($deliveryQuote))
            ->firstOrFail()
            ->deliveryQuote()
            ->firstOrFail();

        $quotes->accept($quote);

        return to_route('account.orders.show', $customerOrder->order_number)
            ->with('status', 'Delivery quote accepted. You can now complete payment.');
    }
}
