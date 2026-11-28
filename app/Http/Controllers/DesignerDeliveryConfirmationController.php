<?php

namespace App\Http\Controllers;

use App\Http\Requests\ConfirmDeliveryCodeRequest;
use App\Models\User;
use App\Services\OrderFulfilmentService;
use Illuminate\Http\RedirectResponse;

class DesignerDeliveryConfirmationController extends Controller
{
    public function __invoke(
        ConfirmDeliveryCodeRequest $request,
        string $designerOrder,
        OrderFulfilmentService $fulfilment,
    ): RedirectResponse {
        /** @var User $user */
        $user = $request->user();
        $order = $user->designerProfile()
            ->firstOrFail()
            ->orders()
            ->where('reference', $designerOrder)
            ->firstOrFail();

        $fulfilment->confirmByCode(
            $order,
            $request->string('confirmation_code')->toString(),
            $user,
        );

        return to_route('designer.orders.show', $order->reference)
            ->with('status', 'Delivery confirmed successfully.');
    }
}
