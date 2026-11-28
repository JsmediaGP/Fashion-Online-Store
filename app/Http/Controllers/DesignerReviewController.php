<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDesignerReviewRequest;
use App\Models\Order;
use App\Models\User;
use App\Services\DesignerReviewService;
use Illuminate\Http\RedirectResponse;

class DesignerReviewController extends Controller
{
    public function __invoke(
        StoreDesignerReviewRequest $request,
        string $order,
        string $designerOrder,
        DesignerReviewService $reviews,
    ): RedirectResponse {
        /** @var User $user */
        $user = $request->user();
        $customerOrder = Order::query()
            ->whereBelongsTo($user)
            ->where('order_number', $order)
            ->firstOrFail();
        $assignedOrder = $customerOrder->designerOrders()
            ->where('reference', $designerOrder)
            ->firstOrFail();

        $reviews->create($assignedOrder, $user, $request->validated());

        return to_route('account.orders.show', $customerOrder->order_number)
            ->with('status', 'Thank you. Your verified rating is now published.');
    }
}
