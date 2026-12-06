<?php

namespace App\Models;

use App\Enums\CancellationRequestStatus;
use App\Enums\FulfilmentMethod;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PayoutKind;
use App\Enums\PayoutStatus;
use App\Enums\TransferStatus;
use Carbon\CarbonImmutable;
use Database\Factories\DesignerOrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $order_id
 * @property int|null $designer_profile_id
 * @property string $reference
 * @property string $designer_brand_name
 * @property OrderStatus $status
 * @property CarbonImmutable|null $report_window_ends_at
 * @property PayoutStatus|null $payout_status
 * @property int $payout_deduction_minor
 * @property string|null $advance_note
 * @property CarbonImmutable|null $settled_at
 * @property int|null $settlement_minor
 * @property int|null $final_payable_minor
 * @property FulfilmentMethod $fulfilment_method
 * @property int $subtotal_minor
 * @property int $delivery_fee_minor
 * @property int $total_minor
 * @property string|null $pickup_address
 * @property string|null $tracking_reference
 * @property string|null $fulfilment_note
 * @property string|null $cancellation_reason
 * @property Carbon|null $confirmed_at
 * @property Carbon|null $processing_at
 * @property Carbon|null $shipped_at
 * @property Carbon|null $ready_for_pickup_at
 * @property CarbonImmutable|null $delivered_at
 * @property Carbon|null $cancelled_at
 */
#[Fillable([
    'order_id', 'designer_profile_id', 'reference', 'designer_brand_name',
    'status', 'fulfilment_method', 'subtotal_minor', 'delivery_fee_minor',
    'total_minor', 'pickup_address', 'tracking_reference', 'fulfilment_note',
    'cancellation_reason', 'confirmed_at', 'processing_at', 'shipped_at',
    'ready_for_pickup_at', 'delivered_at', 'cancelled_at', 'report_window_ends_at',
    'report_reminder_sent_at', 'payout_status', 'payout_eligible_at', 'payout_deduction_minor',
    'advance_note', 'settled_at', 'settlement_minor', 'final_payable_minor',
])]
class DesignerOrder extends Model
{
    /** @use HasFactory<DesignerOrderFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'fulfilment_method' => FulfilmentMethod::class,
            'confirmed_at' => 'immutable_datetime',
            'processing_at' => 'immutable_datetime',
            'shipped_at' => 'immutable_datetime',
            'ready_for_pickup_at' => 'immutable_datetime',
            'delivered_at' => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
            'report_window_ends_at' => 'immutable_datetime',
            'report_reminder_sent_at' => 'immutable_datetime',
            'payout_status' => PayoutStatus::class,
            'payout_eligible_at' => 'immutable_datetime',
            'settled_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<DesignerProfile, $this> */
    public function designerProfile(): BelongsTo
    {
        return $this->belongsTo(DesignerProfile::class);
    }

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** @return HasOne<DeliveryQuote, $this> */
    public function deliveryQuote(): HasOne
    {
        return $this->hasOne(DeliveryQuote::class);
    }

    /** @return HasOne<OrderFulfilment, $this> */
    public function fulfilment(): HasOne
    {
        return $this->hasOne(OrderFulfilment::class);
    }

    /** @return HasOne<DesignerReview, $this> */
    public function review(): HasOne
    {
        return $this->hasOne(DesignerReview::class);
    }

    /** @return HasOne<CustomRequest, $this> */
    public function customRequest(): HasOne
    {
        return $this->hasOne(CustomRequest::class);
    }

    /** @return HasMany<OrderCancellationRequest, $this> */
    public function cancellationRequests(): HasMany
    {
        return $this->hasMany(OrderCancellationRequest::class);
    }

    /** @return HasMany<OrderIssue, $this> */
    public function issues(): HasMany
    {
        return $this->hasMany(OrderIssue::class);
    }

    /** @return HasOne<OrderIssue, $this> */
    public function alterationIssue(): HasOne
    {
        return $this->hasOne(OrderIssue::class, 'alteration_designer_order_id');
    }

    public function isCustomWork(): bool
    {
        return $this->customRequest()->exists() || $this->alterationIssue()->exists();
    }

    /**
     * Determine whether any problem may still be reported, not only a faulty item.
     */
    public function reportWindowIsOpen(): bool
    {
        return (bool) $this->report_window_ends_at?->isFuture();
    }

    /**
     * Get the last moment a faulty item may be reported, after the normal report period.
     */
    public function hiddenFaultDeadline(): ?CarbonImmutable
    {
        return $this->delivered_at?->addDays((int) config('marketplace.hidden_fault_days'));
    }

    public function canReportIssue(): bool
    {
        return $this->status === OrderStatus::Delivered
            && ($this->reportWindowIsOpen() || (bool) $this->hiddenFaultDeadline()?->isFuture())
            && $this->order->payment_status === PaymentStatus::Paid
            && ! $this->issues()->open()->exists();
    }

    /** @return HasMany<DesignerPayout, $this> */
    public function payouts(): HasMany
    {
        return $this->hasMany(DesignerPayout::class);
    }

    /**
     * Get everything this order earns the designer. Negative means they owe more than they earned.
     */
    public function entitlementMinor(): int
    {
        return $this->total_minor - (int) $this->payout_deduction_minor;
    }

    public function payoutAmountMinor(): int
    {
        return max(0, $this->entitlementMinor());
    }

    public function sentMinor(): int
    {
        return (int) $this->payouts->where('status', TransferStatus::Paid)->sum('amount_minor');
    }

    public function beingSentMinor(): int
    {
        return (int) $this->payouts->whereIn('status', [TransferStatus::PendingApproval, TransferStatus::Processing])->sum('amount_minor');
    }

    /**
     * Get the amount used to repay what the designer already owed.
     */
    public function recoveredMinor(): int
    {
        return $this->settled_at === null ? 0 : max(0, (int) $this->settlement_minor) - (int) $this->final_payable_minor;
    }

    public function remainingMinor(): int
    {
        $expected = $this->status === OrderStatus::Cancelled && $this->settled_at === null ? 0 : $this->payoutAmountMinor();

        return $this->settled_at !== null && $this->status === OrderStatus::Cancelled
            ? max(0, (int) $this->final_payable_minor - (int) $this->payouts->where('kind', PayoutKind::Final)->whereIn('status', [TransferStatus::Paid, TransferStatus::PendingApproval, TransferStatus::Processing])->sum('amount_minor'))
            : max(0, $expected - $this->sentMinor() - $this->beingSentMinor() - $this->recoveredMinor());
    }

    public function hasPendingCancellation(): bool
    {
        return $this->cancellationRequests()
            ->where('status', CancellationRequestStatus::PendingReview)
            ->exists();
    }

    public function formattedTotal(): string
    {
        return '₦'.number_format($this->total_minor / 100, 2);
    }
}
