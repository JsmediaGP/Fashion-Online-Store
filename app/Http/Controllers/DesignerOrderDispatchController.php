<?php

namespace App\Http\Controllers;

use App\Http\Requests\DispatchDesignerOrderRequest;
use App\Models\User;
use App\Services\OrderFulfilmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;

class DesignerOrderDispatchController extends Controller
{
    public function __invoke(
        DispatchDesignerOrderRequest $request,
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
        $proof = $request->file('dispatch_proof');

        if (! $proof instanceof UploadedFile) {
            abort(422);
        }

        $fulfilment->dispatch($order, $request->validated(), $proof);

        return to_route('designer.orders.show', $order->reference)
            ->with('status', 'Dispatch recorded and the customer has been notified.');
    }
}
