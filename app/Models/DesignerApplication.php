<?php

namespace App\Models;

use App\Enums\DesignerApplicationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'user_id', 'status', 'brand_name', 'slug', 'business_phone', 'city', 'state',
    'years_experience', 'categories', 'bio', 'portfolio_url', 'instagram_handle',
    'review_notes', 'submitted_at', 'reviewed_at', 'reviewed_by',
])]
class DesignerApplication extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => DesignerApplicationStatus::class,
            'categories' => 'array',
            'submitted_at' => 'immutable_datetime',
            'reviewed_at' => 'immutable_datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function designerProfile(): HasOne
    {
        return $this->hasOne(DesignerProfile::class);
    }
}
