<?php

namespace App\Models;

use App\Enums\CancellationRequestStatus;
use App\Enums\FulfilmentMethod;
use App\Enums\OrderStatus;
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
 * @property Carbon|null $delivered_at
 * @property Carbon|null $cancelled_at
 */
#[Fillable([
    'order_id', 'designer_profile_id', 'reference', 'designer_brand_name',
    'status', 'fulfilment_method', 'subtotal_minor', 'delivery_fee_minor',
    'total_minor', 'pickup_address', 'tracking_reference', 'fulfilment_note',
    'cancellation_reason', 'confirmed_at', 'processing_at', 'shipped_at',
    'ready_for_pickup_at', 'delivered_at', 'cancelled_at',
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
