<?php

namespace App\Models;

use App\Enums\CustomRequestStatus;
use App\Enums\DesignerProfileStatus;
use App\Enums\PayoutAccountStatus;
use Carbon\CarbonImmutable;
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
 * @property bool $is_accepting_orders
 * @property int|null $custom_order_limit
 * @property CarbonImmutable|null $away_from
 * @property CarbonImmutable|null $away_until
 * @property string|null $availability_note
 * @property-read DesignerPayoutAccount|null $payoutAccount
 */
#[Fillable([
    'user_id', 'designer_application_id', 'status', 'brand_name', 'slug', 'bio',
    'city', 'state', 'categories', 'business_email', 'business_phone', 'website_url',
    'instagram_handle', 'logo_path', 'cover_image_path', 'offers_ready_to_wear',
    'offers_custom_orders', 'turnaround_min_days', 'turnaround_max_days',
    'pickup_available', 'delivery_available', 'pickup_address', 'return_policy',
    'alteration_policy', 'is_published', 'profile_completed_at', 'published_at', 'approved_at',
    'is_accepting_orders', 'custom_order_limit', 'away_from', 'away_until', 'availability_note',
])]
class DesignerProfile extends Model
{
    protected $attributes = ['is_accepting_orders' => true];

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
            'is_accepting_orders' => 'boolean',
            'away_from' => 'immutable_date',
            'away_until' => 'immutable_date',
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

    /**
     * A designer who pauses stays visible in the shop but takes no new orders.
     */
    public function isSellingNow(): bool
    {
        return $this->canTakeOrders() && $this->is_accepting_orders;
    }

    public function isAway(): bool
    {
        return $this->away_from !== null
            && $this->away_until !== null
            && today()->betweenIncluded($this->away_from, $this->away_until);
    }

    /**
     * Count the paid custom pieces this designer is still making.
     */
    public function customWorkload(): int
    {
        return $this->customRequests()
            ->whereIn('status', [CustomRequestStatus::Confirmed, CustomRequestStatus::InProduction, CustomRequestStatus::Fitting])
            ->count();
    }

    /**
     * Explain why a new custom request cannot be sent, or return null when it can.
     */
    public function customRequestBlocker(): ?string
    {
        return match (true) {
            ! $this->canTakeOrders() || ! $this->offers_custom_orders => 'This designer is not accepting custom requests.',
            ! $this->is_accepting_orders => "{$this->brand_name} is not taking new orders right now.",
            $this->isAway() => "{$this->brand_name} is away until {$this->away_until?->format('j F Y')}. Please send your request after that date.",
            $this->custom_order_limit !== null && $this->customWorkload() >= $this->custom_order_limit => "{$this->brand_name} is fully booked for custom pieces. Please check again soon.",
            default => null,
        };
    }

    /**
     * Summarise the designer's availability for shoppers, or return null when nothing is unusual.
     */
    public function availabilityMessage(): ?string
    {
        return match (true) {
            ! $this->is_accepting_orders => "{$this->brand_name} is not taking new orders right now.",
            $this->isAway() => "{$this->brand_name} is away until {$this->away_until?->format('j F Y')}. Orders placed now will be handled after that.",
            default => null,
        };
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
