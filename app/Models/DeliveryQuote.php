<?php

namespace App\Models;

use App\Enums\DeliveryQuoteStatus;
use App\Enums\FulfilmentMethod;
use Database\Factories\DeliveryQuoteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $designer_order_id
 * @property DeliveryQuoteStatus $status
 * @property FulfilmentMethod $fulfilment_method
 * @property string $origin_state
 * @property string $origin_city
 * @property string $destination_state
 * @property string $destination_city
 * @property string|null $provider_name
 * @property string|null $service_name
 * @property string|null $origin_terminal
 * @property string|null $destination_terminal
 * @property int $delivery_fee_minor
 * @property int $packaging_fee_minor
 * @property int $service_fee_minor
 * @property int $total_fee_minor
 * @property int|null $estimated_min_days
 * @property int|null $estimated_max_days
 * @property string|null $designer_note
 * @property int $revision
 * @property Carbon|null $expires_at
 * @property Carbon|null $quoted_at
 * @property Carbon|null $accepted_at
 */
#[Fillable([
    'designer_order_id', 'status', 'fulfilment_method', 'origin_state', 'origin_city',
    'destination_state', 'destination_city', 'provider_name', 'service_name',
    'origin_terminal', 'destination_terminal', 'delivery_fee_minor',
    'packaging_fee_minor', 'service_fee_minor', 'total_fee_minor',
    'estimated_min_days', 'estimated_max_days', 'designer_note', 'revision',
    'expires_at', 'quoted_at', 'accepted_at', 'declined_at',
])]
class DeliveryQuote extends Model
{
    /** @use HasFactory<DeliveryQuoteFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => DeliveryQuoteStatus::class,
            'fulfilment_method' => FulfilmentMethod::class,
            'expires_at' => 'immutable_datetime',
            'quoted_at' => 'immutable_datetime',
            'accepted_at' => 'immutable_datetime',
            'declined_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<DesignerOrder, $this> */
    public function designerOrder(): BelongsTo
    {
        return $this->belongsTo(DesignerOrder::class);
    }

    public function formattedTotal(): string
    {
        return '₦'.number_format($this->total_fee_minor / 100, 2);
    }
}
