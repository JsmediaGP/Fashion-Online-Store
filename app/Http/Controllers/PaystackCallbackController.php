<?php

namespace App\Http\Controllers;

use App\Enums\PaymentTransactionStatus;
use App\Exceptions\PaymentGatewayException;
use App\Models\PaymentTransaction;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PaystackCallbackController extends Controller
{
    public function __invoke(Request $request, PaymentService $payments): View|RedirectResponse
    {
        $validated = $request->validate([
            'reference' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9.=-]+$/'],
        ]);
        $payment = PaymentTransaction::query()
            ->where('reference', $validated['reference'])
            ->with('order')
            ->firstOrFail();
        $error = null;

        try {
            $payment = $payments->verify($payment);
        } catch (PaymentGatewayException $exception) {
            $error = $exception->getMessage();
        }

        $successful = $payment->status === PaymentTransactionStatus::Successful;
        $user = $request->user();

        if ($user instanceof User && $payment->order->user_id === $user->id) {
            return to_route('account.orders.show', $payment->order->order_number)
                ->with(
                    $successful ? 'status' : 'payment_error',
                    $successful ? 'Payment confirmed. Your order is now with the designer.' : ($error ?? 'Payment was not completed. You can try again.'),
                );
        }

        return view('payments.result', [
            'successful' => $successful,
            'message' => $error ?? ($successful
                ? 'Your payment was confirmed successfully.'
                : 'This payment has not been completed.'),
        ]);
    }
}
