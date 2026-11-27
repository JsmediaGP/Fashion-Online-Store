<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Http\Requests\UpdateDesignerOrderStatusRequest;
use App\Models\User;
use App\Services\DesignerOrderWorkflow;
use Illuminate\Http\RedirectResponse;

class DesignerOrderStatusController extends Controller
{
    public function __invoke(
        UpdateDesignerOrderStatusRequest $request,
        string $designerOrder,
        DesignerOrderWorkflow $workflow,
    ): RedirectResponse {
        /** @var User $user */
        $user = $request->user();
        $order = $user->designerProfile()
            ->firstOrFail()
            ->orders()
            ->where('reference', $designerOrder)
            ->firstOrFail();

        $workflow->transition(
            $order,
            OrderStatus::from($request->string('status')->toString()),
            $request->safe()->only(['tracking_reference', 'fulfilment_note', 'cancellation_reason']),
        );

        return to_route('designer.orders.show', $order->reference)
            ->with('status', 'Order status updated successfully.');
    }
}
