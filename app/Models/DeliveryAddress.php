<?php

namespace App\Models;

use Database\Factories\DeliveryAddressFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property string $label
 * @property string $contact_name
 * @property string $contact_phone
 * @property string $address_line_one
 * @property string|null $address_line_two
 * @property string $city
 * @property string $state
 * @property string|null $delivery_instructions
 * @property bool $is_default
 * @property-read User $user
 */
#[Fillable([
    'label', 'contact_name', 'contact_phone', 'address_line_one', 'address_line_two',
    'city', 'state', 'delivery_instructions', 'is_default',
])]
class DeliveryAddress extends Model
{
    /** @use HasFactory<DeliveryAddressFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['is_default' => 'boolean'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @param Builder<DeliveryAddress> $query */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderByDesc('is_default')->orderByDesc('id');
    }
}
