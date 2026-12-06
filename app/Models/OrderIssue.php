<?php

namespace App\Models;

use App\Enums\IssueParty;
use App\Enums\IssueReason;
use App\Enums\IssueRemedy;
use App\Enums\IssueStatus;
use Carbon\CarbonImmutable;
use Database\Factories\OrderIssueFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * @property int $id
 * @property string $reference
 * @property int $order_id
 * @property int $designer_order_id
 * @property int|null $order_item_id
 * @property int|null $alteration_designer_order_id
 * @property IssueReason $reason
 * @property IssueRemedy $remedy
 * @property IssueParty $responsible_party
 * @property IssueStatus $status
 * @property bool $reported_after_window
 * @property string $description
 * @property string|null $designer_response
 * @property string|null $decision_note
 * @property int|null $refund_amount_minor
 * @property int $platform_fee_refund_minor
 * @property int|null $alteration_fee_minor
 * @property int $return_cost_minor
 * @property string|null $return_provider
 * @property string|null $return_tracking
 * @property string|null $refund_reference
 * @property CarbonImmutable|null $decided_at
 * @property CarbonImmutable|null $refunded_at
 * @property CarbonImmutable|null $due_at
 * @property-read Order $order
 * @property-read DesignerOrder $designerOrder
 */
#[Fillable([
    'reference', 'order_id', 'designer_order_id', 'order_item_id', 'opened_by_user_id',
    'decided_by_user_id', 'refunded_by_user_id', 'alteration_designer_order_id', 'reason',
    'remedy', 'responsible_party', 'reported_after_window', 'status', 'description', 'designer_response',
    'decision_note', 'refund_amount_minor', 'platform_fee_refund_minor', 'alteration_fee_minor', 'return_cost_minor',
    'return_provider', 'return_tracking', 'refund_reference', 'due_at', 'decided_at',
    'refunded_at', 'resolved_at',
])]
class OrderIssue extends Model
{
    /** @use HasFactory<OrderIssueFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'reason' => IssueReason::class,
            'remedy' => IssueRemedy::class,
            'responsible_party' => IssueParty::class,
            'reported_after_window' => 'boolean',
            'status' => IssueStatus::class,
            'due_at' => 'immutable_datetime',
            'decided_at' => 'immutable_datetime',
            'refunded_at' => 'immutable_datetime',
            'resolved_at' => 'immutable_datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    /** @param Builder<OrderIssue> $query */
    public function scopeOpen(Builder $query): void
    {
        $query->whereNotIn('status', IssueStatus::finished());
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

    /** @return BelongsTo<DesignerOrder, $this> */
    public function alterationDesignerOrder(): BelongsTo
    {
        return $this->belongsTo(DesignerOrder::class, 'alteration_designer_order_id');
    }

    /** @return BelongsTo<OrderItem, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id');
    }

    /** @return BelongsTo<User, $this> */
    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by_user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function refundedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'refunded_by_user_id');
    }

    /** @return MorphMany<Refund, $this> */
    public function refunds(): MorphMany
    {
        return $this->morphMany(Refund::class, 'refundable');
    }

    /** @return HasMany<OrderIssueAttachment, $this> */
    public function attachments(): HasMany
    {
        return $this->hasMany(OrderIssueAttachment::class);
    }

    /** @return HasMany<OrderIssueMessage, $this> */
    public function messages(): HasMany
    {
        return $this->hasMany(OrderIssueMessage::class);
    }

    /**
     * Get the return delivery cost that the designer owes the customer.
     */
    public function reimbursementMinor(): int
    {
        return $this->responsible_party === IssueParty::Designer ? (int) $this->return_cost_minor : 0;
    }

    /**
     * Get the part of the refund that comes out of the designer's earnings. When the designer is at fault
     * this includes the platform fee returned to the customer, so Asonex does not pay for their mistake.
     */
    public function designerCostMinor(): int
    {
        return $this->amountDueMinor();
    }

    /**
     * Get everything the customer is owed, including their platform fee.
     */
    public function amountDueMinor(): int
    {
        $refund = $this->remedy === IssueRemedy::Refund ? (int) $this->refund_amount_minor + (int) $this->platform_fee_refund_minor : 0;

        return $refund + $this->reimbursementMinor();
    }

    public static function formatMinor(?int $amount): string
    {
        return '₦'.number_format(((int) $amount) / 100, 2);
    }
}
