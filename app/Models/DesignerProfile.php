<?php

namespace App\Models;

use App\Enums\DesignerProfileStatus;
use App\Enums\PayoutAccountStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Validation\ValidationException;

/**
 * @property int $id
 * @property int $user_id
 * @property DesignerProfileStatus $status
 * @property string $brand_name
 * @property string $slug
 * @property array<int, string> $categories
 * @property bool $is_published
 * @property-read DesignerPayoutAccount|null $payoutAccount
 */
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

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<DesignerApplication, $this> */
    public function application(): BelongsTo
    {
        return $this->belongsTo(DesignerApplication::class, 'designer_application_id');
    }

    /** @return HasMany<Product, $this> */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /** @return HasMany<DesignerOrder, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(DesignerOrder::class);
    }

    /** @return HasMany<DesignerReview, $this> */
    public function reviews(): HasMany
    {
        return $this->hasMany(DesignerReview::class);
    }

    /** @return HasMany<CustomRequest, $this> */
    public function customRequests(): HasMany
    {
        return $this->hasMany(CustomRequest::class);
    }

    /** @return HasOne<DesignerPayoutAccount, $this> */
    public function payoutAccount(): HasOne
    {
        return $this->hasOne(DesignerPayoutAccount::class);
    }

    /**
     * Designers must give usable bank details before they can sell or run orders.
     */
    public function hasPayoutDetails(): bool
    {
        return $this->payoutAccount !== null && $this->payoutAccount->status !== PayoutAccountStatus::Rejected;
    }

    public function canTakeOrders(): bool
    {
        return $this->status === DesignerProfileStatus::Active && $this->is_published && $this->hasPayoutDetails();
    }

    public function ensurePayoutDetails(string $errorKey): void
    {
        if (! $this->hasPayoutDetails()) {
            throw ValidationException::withMessages([$errorKey => 'Add your bank details under Earnings before you continue.']);
        }
    }

    /** @param Builder<DesignerProfile> $query */
    public function scopeTakingOrders(Builder $query): void
    {
        $query->where('status', DesignerProfileStatus::Active)
            ->where('is_published', true)
            ->whereHas('payoutAccount', fn (Builder $query) => $query->whereNot('status', PayoutAccountStatus::Rejected));
    }

    /** @return HasMany<DesignerPayout, $this> */
    public function payouts(): HasMany
    {
        return $this->hasMany(DesignerPayout::class);
    }

    /** @return HasMany<DesignerLedgerEntry, $this> */
    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(DesignerLedgerEntry::class);
    }
}
