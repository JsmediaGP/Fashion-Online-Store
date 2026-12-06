<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDeliveryProofRequest;
use App\Models\User;
use App\Services\OrderFulfilmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;

class DesignerDeliveryProofController extends Controller
{
    public function __invoke(
        StoreDeliveryProofRequest $request,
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
        $proof = $request->file('delivery_proof');

        if (! $proof instanceof UploadedFile) {
            abort(422);
        }

        $fulfilment->markDelivered($order, $user, $proof);

        return to_route('designer.orders.show', $order->reference)
            ->with('status', 'Delivery proof saved. The customer has been asked to confirm.');
    }
}
