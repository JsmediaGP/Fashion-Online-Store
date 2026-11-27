<?php

namespace App\Http\Controllers;

use App\Http\Requests\PlaceOrderRequest;
use App\Models\CartItem;
use App\Models\User;
use App\Services\AuthenticationRedirector;
use App\Services\CartService;
use App\Services\OrderService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function index(
        Request $request,
        AuthenticationRedirector $redirector,
        CartService $cart,
    ): View|RedirectResponse {
        /** @var User $user */
        $user = $request->user();

        if (! $redirector->usesMarketplace($user)) {
            return to_route('dashboard');
        }

        $items = $cart->itemsFor($user);

        if ($items->isEmpty()) {
            return to_route('cart.index')->with('status', 'Add something to your cart before checking out.');
        }

        return view('checkout.index', [
            'user' => $user,
            'items' => $items,
            'designerGroups' => $items->groupBy(fn (CartItem $item): int => $item->variant->product->designer_profile_id),
            'subtotalMinor' => $items->sum(fn (CartItem $item): int => $item->subtotalMinor()),
        ]);
    }

    public function store(PlaceOrderRequest $request, OrderService $orders): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $order = $orders->place($user, $request->validated());

        return to_route('account.orders.show', $order->order_number)
            ->with('status', 'Your order was created. Complete payment to send it to the designer.');
    }
}
