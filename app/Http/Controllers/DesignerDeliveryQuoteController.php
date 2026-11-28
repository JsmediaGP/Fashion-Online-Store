<?php

namespace App\Http\Controllers;

use App\Http\Requests\SubmitDeliveryQuoteRequest;
use App\Models\User;
use App\Services\DeliveryQuoteService;
use Illuminate\Http\RedirectResponse;

class DesignerDeliveryQuoteController extends Controller
{
    public function __invoke(
        SubmitDeliveryQuoteRequest $request,
        string $designerOrder,
        DeliveryQuoteService $quotes,
    ): RedirectResponse {
        /** @var User $user */
        $user = $request->user();
        $order = $user->designerProfile()
            ->firstOrFail()
            ->orders()
            ->where('reference', $designerOrder)
            ->firstOrFail();
        $quote = $order->deliveryQuote()->firstOrFail();

        $quotes->submit($quote, $request->validated());

        return to_route('designer.orders.show', $order->reference)
            ->with('status', 'Delivery quote sent to the customer.');
    }
}
