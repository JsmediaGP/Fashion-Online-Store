<?php

namespace App\Models;

use App\Enums\PaymentTransactionStatus;
use Database\Factories\PaymentTransactionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $order_id
 * @property string $provider
 * @property string $reference
 * @property PaymentTransactionStatus $status
 * @property int $amount_minor
 * @property string $currency
 * @property string|null $payer_email
 * @property int|null $provider_transaction_id
 * @property string|null $authorization_url
 * @property string|null $access_code
 * @property string|null $gateway_response
 * @property string|null $failure_message
 * @property Carbon|null $initialized_at
 * @property Carbon|null $paid_at
 * @property Carbon|null $verified_at
 */
#[Fillable([
    'order_id', 'provider', 'reference', 'status', 'amount_minor', 'currency', 'payer_email',
    'provider_transaction_id', 'authorization_url', 'access_code',
    'gateway_response', 'failure_message', 'initialized_at', 'paid_at', 'verified_at',
])]
class PaymentTransaction extends Model
{
    /** @use HasFactory<PaymentTransactionFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => PaymentTransactionStatus::class,
            'initialized_at' => 'immutable_datetime',
            'paid_at' => 'immutable_datetime',
            'verified_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
