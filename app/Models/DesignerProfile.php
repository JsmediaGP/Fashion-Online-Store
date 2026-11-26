<?php

namespace App\Models;

use App\Enums\DesignerProfileStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id', 'designer_application_id', 'status', 'brand_name', 'slug', 'bio',
    'city', 'state', 'categories', 'business_email', 'business_phone', 'website_url',
    'instagram_handle', 'logo_path', 'cover_image_path', 'offers_ready_to_wear',
    'offers_custom_orders', 'turnaround_min_days', 'turnaround_max_days',
    'pickup_available', 'delivery_available', 'pickup_address', 'return_policy',
    'alteration_policy', 'is_published', 'profile_completed_at', 'published_at', 'approved_at',
])]
class DesignerProfile extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => DesignerProfileStatus::class,
            'categories' => 'array',
            'offers_ready_to_wear' => 'boolean',
            'offers_custom_orders' => 'boolean',
            'pickup_available' => 'boolean',
            'delivery_available' => 'boolean',
            'is_published' => 'boolean',
            'profile_completed_at' => 'immutable_datetime',
            'published_at' => 'immutable_datetime',
            'approved_at' => 'immutable_datetime',
        ];
    }

    public function isComplete(): bool
    {
        return filled($this->brand_name)
            && filled($this->bio)
            && filled($this->city)
            && filled($this->state)
            && filled($this->business_email)
            && filled($this->business_phone)
            && filled($this->logo_path)
            && count($this->categories ?? []) > 0
            && ($this->offers_ready_to_wear || $this->offers_custom_orders)
            && ($this->pickup_available || $this->delivery_available);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(DesignerApplication::class, 'designer_application_id');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
