<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Http\Requests\UpdateDesignerOrderStatusRequest;
use App\Models\User;
use App\Services\DesignerOrderWorkflow;
use App\Services\OrderCancellationService;
use App\Services\OrderFulfilmentService;
use Illuminate\Http\RedirectResponse;

class DesignerOrderStatusController extends Controller
{
    public function __invoke(
        UpdateDesignerOrderStatusRequest $request,
        string $designerOrder,
        DesignerOrderWorkflow $workflow,
        OrderFulfilmentService $fulfilment,
        OrderCancellationService $cancellations,
    ): RedirectResponse {
        /** @var User $user */
        $user = $request->user();
        $order = $user->designerProfile()
            ->firstOrFail()
            ->orders()
            ->where('reference', $designerOrder)
            ->firstOrFail();

        $nextStatus = OrderStatus::from($request->string('status')->toString());
        $data = $request->safe()->only(['tracking_reference', 'fulfilment_note', 'cancellation_reason']);

        if ($nextStatus === OrderStatus::Processing && $order->customRequest !== null) {
            $request->validate(['measurements_confirmed' => ['accepted']], ['measurements_confirmed.accepted' => 'Confirm the measurements before starting work.']);
        }

        if ($nextStatus === OrderStatus::Cancelled) {
            $cancellations->cancelByDesigner($order, $user, (string) $data['cancellation_reason']);
        } elseif ($nextStatus === OrderStatus::ReadyForPickup) {
            $fulfilment->readyForPickup($order, $data);
        } else {
            $workflow->transition($order, $nextStatus, $data);
        }

        return to_route('designer.orders.show', $order->reference)
            ->with('status', 'Order status updated successfully.');
    }
}
