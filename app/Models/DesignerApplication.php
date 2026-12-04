<?php

namespace App\Models;

use App\Enums\BusinessRegistrationType;
use App\Enums\DesignerApplicationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property DesignerApplicationStatus $status
 * @property BusinessRegistrationType|null $registration_type
 * @property list<string> $categories
 */
#[Fillable([
    'user_id', 'status', 'brand_name', 'slug', 'business_phone', 'city', 'state',
    'years_experience', 'categories', 'bio', 'portfolio_url', 'instagram_handle',
    'registration_type', 'registration_number',
    'review_notes', 'submitted_at', 'reviewed_at', 'reviewed_by',
])]
class DesignerApplication extends Model
{
    protected function casts(): array
    {
        return [
            'status' => DesignerApplicationStatus::class,
            'categories' => 'array',
            'submitted_at' => 'immutable_datetime',
            'reviewed_at' => 'immutable_datetime',
            'registration_type' => BusinessRegistrationType::class,
            'registration_checked_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<User, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /** @return BelongsTo<User, $this> */
    public function registrationChecker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registration_checked_by');
    }

    public function hasCheckedRegistration(): bool
    {
        return $this->registration_type !== null && $this->registration_checked_at !== null;
    }

    /** @return HasOne<DesignerProfile, $this> */
    public function designerProfile(): HasOne
    {
        return $this->hasOne(DesignerProfile::class);
    }
}
