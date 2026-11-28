<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\DesignerOrder;
use App\Models\DesignerReview;
use App\Models\User;
use App\Notifications\DesignerReviewReceived;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DesignerReviewService
{
    /** @param array<string, mixed> $data */
    public function create(DesignerOrder $designerOrder, User $customer, array $data): DesignerReview
    {
        $review = DB::transaction(function () use ($designerOrder, $customer, $data): DesignerReview {
            $lockedOrder = DesignerOrder::query()->lockForUpdate()->findOrFail($designerOrder->id);

            if ($lockedOrder->order()->whereBelongsTo($customer)->doesntExist()) {
                abort(404);
            }

            if ($lockedOrder->status !== OrderStatus::Delivered) {
                throw ValidationException::withMessages([
                    'rating' => 'You can rate this designer after delivery is confirmed.',
                ]);
            }

            if ($lockedOrder->review()->exists()) {
                throw ValidationException::withMessages([
                    'rating' => 'You have already rated this designer for this order.',
                ]);
            }

            return $lockedOrder->review()->create([
                'designer_profile_id' => $lockedOrder->designer_profile_id,
                'user_id' => $customer->id,
                'rating' => $data['rating'],
                'comment' => $this->nullableTrim($data['comment'] ?? null),
                'published_at' => now(),
            ])->load(['designerOrder.designerProfile.user', 'user']);
        });

        $review->designerProfile->user?->notify(new DesignerReviewReceived(
            $review->designerOrder->reference,
            $customer->name,
            $review->rating,
        ));

        return $review;
    }

    private function nullableTrim(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
