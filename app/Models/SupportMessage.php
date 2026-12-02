<?php

namespace App\Models;

use App\Enums\SupportTopic;
use Carbon\CarbonImmutable;
use Database\Factories\SupportMessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $reference
 * @property int|null $user_id
 * @property string $name
 * @property string $email
 * @property SupportTopic $topic
 * @property string|null $order_reference
 * @property string $message
 * @property CarbonImmutable|null $closed_at
 * @property CarbonImmutable $created_at
 * @property-read User|null $user
 * @property-read User|null $closedBy
 */
#[Fillable(['reference', 'user_id', 'name', 'email', 'topic', 'order_reference', 'message', 'closed_at', 'closed_by_user_id'])]
class SupportMessage extends Model
{
    /** @use HasFactory<SupportMessageFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['topic' => SupportTopic::class, 'closed_at' => 'immutable_datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<User, $this> */
    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by_user_id');
    }
}
