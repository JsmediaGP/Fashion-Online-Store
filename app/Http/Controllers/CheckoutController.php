<?php

namespace App\Http\Controllers;

use App\Enums\NigeriaState;
use App\Enums\OrderStatus;
use App\Http\Requests\PlaceOrderRequest;
use App\Models\CartItem;
use App\Models\User;
use App\Services\AddressBook;
use App\Services\AuthenticationRedirector;
use App\Services\CartService;
use App\Services\OrderService;
use App\Services\PlatformFee;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function index(
        Request $request,
        AuthenticationRedirector $redirector,
        CartService $cart,
        PlatformFee $platformFee,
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

        $subtotalMinor = $items->sum(fn (CartItem $item): int => $item->subtotalMinor());

        return view('checkout.index', [
            'user' => $user,
            'items' => $items,
            'designerGroups' => $items->groupBy(fn (CartItem $item): int => $item->variant->product->designer_profile_id),
            'subtotalMinor' => $subtotalMinor,
            'platformFeeMinor' => $platformFee->calculate($subtotalMinor),
            'states' => NigeriaState::cases(),
            'addresses' => $user->deliveryAddresses()->ordered()->get(),
        ]);
    }

    public function store(PlaceOrderRequest $request, OrderService $orders, AddressBook $addresses): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $order = $orders->place($user, $request->validated());

        if ($request->boolean('save_address')) {
            $addresses->remember($user, $request->validated());
        }

        $message = $order->status === OrderStatus::AwaitingDeliveryQuote
            ? 'Your order was created. The designer will send the delivery quote before payment.'
            : 'Your order was created. Complete payment to send it to the designer.';

        return to_route('account.orders.show', $order->order_number)->with('status', $message);
    }
}
