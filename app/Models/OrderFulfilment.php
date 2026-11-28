<?php

namespace App\Models;

use App\Enums\FulfilmentConfirmationMethod;
use Database\Factories\OrderFulfilmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $designer_order_id
 * @property string|null $provider_name
 * @property string|null $service_name
 * @property string|null $tracking_reference
 * @property string|null $waybill_number
 * @property string|null $proof_path
 * @property string|null $proof_original_name
 * @property string|null $proof_mime
 * @property string $confirmation_code
 * @property string $confirmation_code_hash
 * @property int $confirmation_attempts
 * @property int|null $confirmed_by_user_id
 * @property FulfilmentConfirmationMethod|null $confirmation_method
 * @property Carbon|null $expected_delivery_at
 * @property Carbon|null $dispatched_at
 * @property Carbon|null $ready_for_pickup_at
 * @property Carbon|null $confirmed_at
 */
#[Fillable([
    'designer_order_id', 'provider_name', 'service_name', 'tracking_reference',
    'waybill_number', 'proof_path', 'proof_original_name', 'proof_mime',
    'confirmation_code', 'confirmation_code_hash', 'confirmation_attempts',
    'confirmed_by_user_id', 'confirmation_method', 'expected_delivery_at',
    'dispatched_at', 'ready_for_pickup_at', 'confirmed_at',
])]
#[Hidden(['confirmation_code', 'confirmation_code_hash'])]
class OrderFulfilment extends Model
{
    /** @use HasFactory<OrderFulfilmentFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'confirmation_code' => 'encrypted',
            'confirmation_method' => FulfilmentConfirmationMethod::class,
            'expected_delivery_at' => 'immutable_date',
            'dispatched_at' => 'immutable_datetime',
            'ready_for_pickup_at' => 'immutable_datetime',
            'confirmed_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<DesignerOrder, $this> */
    public function designerOrder(): BelongsTo
    {
        return $this->belongsTo(DesignerOrder::class);
    }

    /** @return BelongsTo<User, $this> */
    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by_user_id');
    }
}
