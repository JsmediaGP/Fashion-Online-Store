<?php

namespace App\Models;

use Database\Factories\DesignerReviewFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $designer_order_id
 * @property int $designer_profile_id
 * @property int $user_id
 * @property int $rating
 * @property string|null $comment
 * @property Carbon $published_at
 */
#[Fillable([
    'designer_order_id', 'designer_profile_id', 'user_id', 'rating', 'comment',
    'published_at',
])]
class DesignerReview extends Model
{
    /** @use HasFactory<DesignerReviewFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['published_at' => 'immutable_datetime'];
    }

    /** @return BelongsTo<DesignerOrder, $this> */
    public function designerOrder(): BelongsTo
    {
        return $this->belongsTo(DesignerOrder::class);
    }

    /** @return BelongsTo<DesignerProfile, $this> */
    public function designerProfile(): BelongsTo
    {
        return $this->belongsTo(DesignerProfile::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
