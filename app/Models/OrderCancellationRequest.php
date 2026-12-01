<?php

namespace App\Models;

use App\Enums\CancellationEligibility;
use App\Enums\CancellationRequester;
use App\Enums\CancellationRequestStatus;
use Database\Factories\OrderCancellationRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $order_id
 * @property int $designer_order_id
 * @property CancellationRequester $requester
 * @property CancellationRequestStatus $status
 * @property CancellationEligibility $eligibility
 * @property string $reason
 * @property string|null $resolution_note
 * @property int|null $refund_amount_minor
 * @property int $platform_fee_refund_minor
 * @property string|null $refund_reference
 * @property Carbon|null $reviewed_at
 * @property Carbon|null $resolved_at
 * @property-read Order $order
 * @property-read DesignerOrder $designerOrder
 */
#[Fillable([
    'order_id', 'designer_order_id', 'requested_by_user_id', 'reviewed_by_user_id', 'resolved_by_user_id',
    'requester', 'status', 'eligibility', 'reason', 'resolution_note', 'refund_amount_minor',
    'platform_fee_refund_minor',
    'refund_reference', 'reviewed_at', 'resolved_at',
])]
class OrderCancellationRequest extends Model
{
    /** @use HasFactory<OrderCancellationRequestFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'requester' => CancellationRequester::class,
            'status' => CancellationRequestStatus::class,
            'eligibility' => CancellationEligibility::class,
            'reviewed_at' => 'immutable_datetime',
            'resolved_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<DesignerOrder, $this> */
    public function designerOrder(): BelongsTo
    {
        return $this->belongsTo(DesignerOrder::class);
    }

    /** @return BelongsTo<User, $this> */
    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by_user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by_user_id');
    }

    /** @return MorphMany<Refund, $this> */
    public function refunds(): MorphMany
    {
        return $this->morphMany(Refund::class, 'refundable');
    }

    public function formattedRefundAmount(): ?string
    {
        return $this->refund_amount_minor === null
            ? null
            : '₦'.number_format(($this->refund_amount_minor + (int) $this->platform_fee_refund_minor) / 100, 2);
    }
}
