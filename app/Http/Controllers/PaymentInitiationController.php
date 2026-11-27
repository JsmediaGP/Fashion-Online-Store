<?php

namespace App\Http\Controllers;

use App\Exceptions\PaymentGatewayException;
use App\Models\Order;
use App\Models\User;
use App\Rules\PaystackEmail;
use App\Services\AuthenticationRedirector;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PaymentInitiationController extends Controller
{
    public function __invoke(
        Request $request,
        string $order,
        AuthenticationRedirector $redirector,
        PaymentService $payments,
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

        $validated = $request->validate([
            'payment_email' => ['required', 'string', 'email:rfc', 'max:255', new PaystackEmail],
        ]);
        $payerEmail = mb_strtolower(trim($validated['payment_email']));

        try {
            $payment = $payments->start($customerOrder, $payerEmail);
        } catch (PaymentGatewayException $exception) {
            return back()->with('payment_error', $exception->getMessage());
        }

        return redirect()->away((string) $payment->authorization_url);
    }
}
