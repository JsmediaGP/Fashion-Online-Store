<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\User;
use App\Rules\PaystackEmail;
use App\Services\AuthenticationRedirector;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AccountOrderController extends Controller
{
    public function index(Request $request, AuthenticationRedirector $redirector): View|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $redirector->usesMarketplace($user)) {
            return to_route('dashboard');
        }

        $orders = $user->orders()
            ->withCount('designerOrders')
            ->latest('placed_at')
            ->paginate(10);

        return view('account.orders.index', compact('orders'));
    }

    public function show(
        Request $request,
        string $order,
        AuthenticationRedirector $redirector,
    ): View|RedirectResponse {
        /** @var User $user */
        $user = $request->user();

        if (! $redirector->usesMarketplace($user)) {
            return to_route('dashboard');
        }

        $order = Order::query()
            ->whereBelongsTo($user)
            ->where('order_number', $order)
            ->with([
                'designerOrders.items.review',
                'designerOrders.deliveryQuote',
                'designerOrders.fulfilment',
                'designerOrders.review',
                'designerOrders.issues',
                'designerOrders.cancellationRequests' => fn ($query) => $query->latest(),
                'latestPayment',
            ])
            ->firstOrFail();

        $paymentEmail = PaystackEmail::accepts($order->contact_email)
            ? mb_strtolower($order->contact_email)
            : '';

        return view('account.orders.show', compact('order', 'paymentEmail'));
    }
}
