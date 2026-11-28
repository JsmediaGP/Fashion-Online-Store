<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\OrderItem;
use App\Models\ProductReview;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductReviewService
{
    /** @param array<string, mixed> $data */
    public function create(OrderItem $orderItem, User $customer, array $data): ProductReview
    {
        return DB::transaction(function () use ($orderItem, $customer, $data): ProductReview {
            $lockedItem = OrderItem::query()->lockForUpdate()->findOrFail($orderItem->id);
            $lockedItem->loadMissing('designerOrder.order');

            if ($lockedItem->designerOrder->order->user_id !== $customer->id) {
                abort(404);
            }

            if ($lockedItem->designerOrder->status !== OrderStatus::Delivered) {
                throw ValidationException::withMessages([
                    'product_rating_'.$lockedItem->id => 'You can rate this product after delivery is confirmed.',
                ]);
            }

            if ($lockedItem->product_id === null) {
                throw ValidationException::withMessages([
                    'product_rating_'.$lockedItem->id => 'This product is no longer available for a verified rating.',
                ]);
            }

            if ($lockedItem->review()->exists()) {
                throw ValidationException::withMessages([
                    'product_rating_'.$lockedItem->id => 'You have already rated this product for this order.',
                ]);
            }

            return $lockedItem->review()->create([
                'product_id' => $lockedItem->product_id,
                'user_id' => $customer->id,
                'rating' => $data['product_rating'],
                'comment' => $this->nullableTrim($data['comment'] ?? null),
                'published_at' => now(),
            ]);
        });
    }

    private function nullableTrim(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
