<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductReviewRequest;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\ProductReviewService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;

class ProductReviewController extends Controller
{
    public function __invoke(
        StoreProductReviewRequest $request,
        string $order,
        int $item,
        ProductReviewService $reviews,
    ): RedirectResponse {
        /** @var User $user */
        $user = $request->user();
        $customerOrder = Order::query()
            ->whereBelongsTo($user)
            ->where('order_number', $order)
            ->firstOrFail();
        $orderItem = OrderItem::query()
            ->whereKey($item)
            ->whereHas(
                'designerOrder',
                fn (Builder $query): Builder => $query->whereBelongsTo($customerOrder, 'order'),
            )
            ->firstOrFail();

        $reviews->create($orderItem, $user, $request->validated());

        return to_route('account.orders.show', $customerOrder->order_number)
            ->with('status', 'Thank you. Your verified product rating is now published.');
    }
}
