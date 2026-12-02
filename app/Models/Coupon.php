<?php

namespace App\Models;

use App\Enums\CouponType;
use Carbon\CarbonImmutable;
use Database\Factories\CouponFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $code
 * @property string|null $description
 * @property CouponType $type
 * @property int $value
 * @property int|null $minimum_order_minor
 * @property int|null $max_redemptions
 * @property int $max_per_customer
 * @property CarbonImmutable|null $starts_at
 * @property CarbonImmutable|null $ends_at
 * @property bool $is_active
 */
#[Fillable(['code', 'description', 'type', 'value', 'minimum_order_minor', 'max_redemptions', 'max_per_customer', 'starts_at', 'ends_at', 'is_active', 'created_by_user_id'])]
class Coupon extends Model
{
    /** @use HasFactory<CouponFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'type' => CouponType::class,
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'is_active' => 'boolean',
        ];
    }

    /** @return HasMany<CouponRedemption, $this> */
    public function redemptions(): HasMany
    {
        return $this->hasMany(CouponRedemption::class);
    }

    /**
     * Describe the discount for people, such as "50% off the platform fee".
     */
    public function summary(): string
    {
        return $this->type === CouponType::Percent
            ? "{$this->value}% off the platform fee"
            : '₦'.number_format($this->value / 100, 2).' off the platform fee';
    }
}
