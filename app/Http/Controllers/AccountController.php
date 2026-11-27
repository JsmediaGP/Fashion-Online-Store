<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuthenticationRedirector;
use App\Services\CartService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function __invoke(
        Request $request,
        AuthenticationRedirector $redirector,
        CartService $cart,
    ): View|RedirectResponse {
        /** @var User $user */
        $user = $request->user();

        if (! $redirector->usesMarketplace($user)) {
            return to_route('dashboard');
        }

        return view('account.overview', [
            'user' => $user,
            'cartQuantity' => $cart->totalQuantity($user),
            'ordersCount' => $user->orders()->count(),
            'recentOrders' => $user->orders()->withCount('designerOrders')->latest('placed_at')->limit(3)->get(),
        ]);
    }
}
