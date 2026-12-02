<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $coupon_id
 * @property int|null $user_id
 * @property int $order_id
 * @property int $discount_minor
 * @property-read Coupon $coupon
 * @property-read Order $order
 */
#[Fillable(['coupon_id', 'user_id', 'order_id', 'discount_minor'])]
class CouponRedemption extends Model
{
    /** @return BelongsTo<Coupon, $this> */
    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Uses that still count: an order cancelled before payment gives the coupon back.
     *
     * @param  Builder<CouponRedemption>  $query
     */
    public function scopeCounted(Builder $query): void
    {
        $query->whereHas('order', fn (Builder $query) => $query
            ->whereIn('payment_status', [PaymentStatus::Paid, PaymentStatus::Refunded])
            ->orWhereNot('status', OrderStatus::Cancelled));
    }
}
