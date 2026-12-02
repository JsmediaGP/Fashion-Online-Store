<?php

namespace App\Services;

use App\Enums\CouponType;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Coupons only reduce the platform fee, so designers are always paid in full and refunds stay correct.
 */
class CouponService
{
    public function __construct(private PlatformFee $platformFee) {}

    /**
     * Check a code for a customer and work out the discount. Pass lock to hold the coupon while ordering.
     *
     * @return array{coupon: Coupon, discount: int, fee: int}
     */
    public function quote(string $code, User $user, int $subtotalMinor, bool $lock = false): array
    {
        $coupon = Coupon::query()
            ->where('code', $this->normalize($code))
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->first();
        $fee = $this->platformFee->calculate($subtotalMinor);

        $problem = match (true) {
            $coupon === null || ! $coupon->is_active => 'This coupon code is not valid.',
            $coupon->starts_at?->isFuture() === true => 'This coupon cannot be used yet.',
            $coupon->ends_at?->isPast() === true => 'This coupon has expired.',
            $coupon->minimum_order_minor !== null && $subtotalMinor < $coupon->minimum_order_minor => 'This coupon needs items worth at least ₦'.number_format($coupon->minimum_order_minor / 100).'.',
            $coupon->max_redemptions !== null && $coupon->redemptions()->counted()->count() >= $coupon->max_redemptions => 'This coupon has been fully used.',
            $coupon->redemptions()->counted()->where('user_id', $user->id)->count() >= $coupon->max_per_customer => 'You have already used this coupon.',
            $fee <= 0 => 'There is no platform fee to discount.',
            default => null,
        };

        if ($problem !== null) {
            throw ValidationException::withMessages(['coupon_code' => $problem]);
        }

        /** @var Coupon $coupon */
        $discount = $coupon->type === CouponType::Percent
            ? (int) round($fee * min($coupon->value, 100) / 100)
            : min($coupon->value, $fee);

        return ['coupon' => $coupon, 'discount' => $discount, 'fee' => $fee];
    }

    public function redeem(Coupon $coupon, User $user, Order $order, int $discountMinor): void
    {
        $order->couponRedemption()->create(['coupon_id' => $coupon->id, 'user_id' => $user->id, 'discount_minor' => $discountMinor]);
    }

    public function normalize(string $code): string
    {
        return Str::upper(trim($code));
    }
}
