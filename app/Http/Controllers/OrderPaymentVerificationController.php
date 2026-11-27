<?php

namespace App\Http\Controllers;

use App\Enums\PaymentTransactionStatus;
use App\Exceptions\PaymentGatewayException;
use App\Models\Order;
use App\Models\User;
use App\Services\AuthenticationRedirector;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OrderPaymentVerificationController extends Controller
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
        $payment = $customerOrder->paymentTransactions()
            ->whereIn('status', [
                PaymentTransactionStatus::Pending,
                PaymentTransactionStatus::Initialized,
            ])
            ->latest()
            ->first();

        if (! $payment) {
            return back()->with('payment_error', 'There is no pending payment to verify for this order.');
        }

        try {
            $payment = $payments->verify($payment);
        } catch (PaymentGatewayException $exception) {
            return back()->with('payment_error', $exception->getMessage());
        }

        if ($payment->status !== PaymentTransactionStatus::Successful) {
            return back()->with('payment_error', 'Paystack has not confirmed this payment yet. If you just paid, wait a moment and try again.');
        }

        return back()->with('status', 'Payment confirmed. Your order is now with the designer.');
    }
}
