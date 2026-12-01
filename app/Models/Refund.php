<?php

namespace App\Models;

use App\Enums\RefundStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * @property int $id
 * @property string $reference
 * @property int $order_id
 * @property RefundStatus $status
 * @property int $amount_minor
 * @property int $bank_transfer_minor
 * @property string|null $provider_reference
 * @property string|null $note
 * @property-read PaymentTransaction $payment
 * @property-read Order $order
 */
#[Fillable([
    'reference', 'refundable_type', 'refundable_id', 'order_id', 'payment_transaction_id', 'initiated_by_user_id',
    'status', 'amount_minor', 'bank_transfer_minor', 'provider_reference', 'note', 'completed_at',
])]
class Refund extends Model
{
    protected function casts(): array
    {
        return ['status' => RefundStatus::class, 'completed_at' => 'immutable_datetime'];
    }

    /** @return MorphTo<Model, $this> */
    public function refundable(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<PaymentTransaction, $this> */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(PaymentTransaction::class, 'payment_transaction_id');
    }

    /** @return BelongsTo<User, $this> */
    public function initiatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'initiated_by_user_id');
    }
}
