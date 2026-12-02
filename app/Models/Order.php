<?php

namespace App\Models;

use App\Enums\CancellationRequestStatus;
use App\Enums\IssueRemedy;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentTransactionStatus;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property int|null $user_id
 * @property string|null $policy_version
 * @property string $order_number
 * @property OrderStatus $status
 * @property PaymentStatus $payment_status
 * @property string $currency
 * @property int $subtotal_minor
 * @property int $delivery_fee_minor
 * @property int $platform_fee_minor
 * @property int $fee_discount_minor
 * @property int $total_minor
 * @property string $contact_name
 * @property string $contact_email
 * @property string $contact_phone
 * @property string|null $address_line_one
 * @property string|null $address_line_two
 * @property string|null $city
 * @property string|null $state
 * @property string|null $delivery_instructions
 * @property string|null $customer_note
 * @property Carbon $placed_at
 * @property Carbon|null $payment_reminder_sent_at
 */
#[Fillable([
    'user_id', 'policy_version', 'order_number', 'status', 'payment_status', 'currency',
    'subtotal_minor', 'delivery_fee_minor', 'platform_fee_minor', 'fee_discount_minor', 'total_minor', 'contact_name',
    'contact_email', 'contact_phone', 'address_line_one', 'address_line_two',
    'city', 'state', 'delivery_instructions', 'customer_note', 'placed_at',
    'payment_reminder_sent_at',
])]
class Order extends Model
{
    protected $attributes = ['fee_discount_minor' => 0];

    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'payment_status' => PaymentStatus::class,
            'placed_at' => 'immutable_datetime',
            'payment_reminder_sent_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<DesignerOrder, $this> */
    public function designerOrders(): HasMany
    {
        return $this->hasMany(DesignerOrder::class);
    }

    /** @return HasMany<PaymentTransaction, $this> */
    public function paymentTransactions(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class);
    }

    /** @return HasMany<OrderCancellationRequest, $this> */
    public function cancellationRequests(): HasMany
    {
        return $this->hasMany(OrderCancellationRequest::class);
    }

    /** @return HasOne<PaymentTransaction, $this> */
    public function latestPayment(): HasOne
    {
        return $this->hasOne(PaymentTransaction::class)->latestOfMany();
    }

    /** @return HasMany<OrderIssue, $this> */
    public function issues(): HasMany
    {
        return $this->hasMany(OrderIssue::class);
    }

    /**
     * Mark the payment as refunded once everything collected has been returned.
     */
    public function refreshRefundStatus(): void
    {
        $refunded = (int) $this->cancellationRequests()->where('status', CancellationRequestStatus::Refunded)->sum(DB::raw('coalesce(refund_amount_minor, 0) + platform_fee_refund_minor'))
            + (int) $this->issues()->whereNotNull('refunded_at')->where('remedy', IssueRemedy::Refund)->sum(DB::raw('coalesce(refund_amount_minor, 0) + platform_fee_refund_minor'));
        $collected = (int) $this->paymentTransactions()->where('status', PaymentTransactionStatus::Successful)->sum('amount_minor');

        if ($refunded >= max($collected, $this->total_minor)) {
            $this->update(['payment_status' => PaymentStatus::Refunded]);
        }
    }

    /** @return HasOne<CouponRedemption, $this> */
    public function couponRedemption(): HasOne
    {
        return $this->hasOne(CouponRedemption::class);
    }

    public function formattedTotal(): string
    {
        return '₦'.number_format($this->total_minor / 100, 2);
    }
}
