<?php

namespace App\Models;

use Database\Factories\CustomRequestMessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $custom_request_id
 * @property int $user_id
 * @property string $body
 * @property Carbon|null $read_at
 */
#[Fillable(['custom_request_id', 'user_id', 'body', 'read_at'])]
class CustomRequestMessage extends Model
{
    /** @use HasFactory<CustomRequestMessageFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    /** @return BelongsTo<CustomRequest, $this> */
    public function customRequest(): BelongsTo
    {
        return $this->belongsTo(CustomRequest::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
