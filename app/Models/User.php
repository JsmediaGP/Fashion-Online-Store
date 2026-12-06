<?php

namespace App\Models;

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property UserRole $role
 * @property AccountStatus $status
 * @property string|null $suspension_reason
 * @property string|null $terms_version
 * @property Carbon|null $terms_accepted_at
 * @property string|null $designer_agreement_version
 * @property Carbon|null $designer_agreement_accepted_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'name', 'email', 'password', 'phone', 'role', 'status', 'google_id',
    'avatar_url', 'onboarding_path', 'email_verified_at',
])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'status' => AccountStatus::class,
            'suspended_at' => 'immutable_datetime',
            'terms_accepted_at' => 'immutable_datetime',
            'designer_agreement_accepted_at' => 'immutable_datetime',
        ];
    }

    /** @return HasOne<DesignerApplication, $this> */
    public function designerApplication(): HasOne
    {
        return $this->hasOne(DesignerApplication::class);
    }

    /** @return HasOne<DesignerProfile, $this> */
    public function designerProfile(): HasOne
    {
        return $this->hasOne(DesignerProfile::class);
    }

    /** @return HasOne<Cart, $this> */
    public function cart(): HasOne
    {
        return $this->hasOne(Cart::class);
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** @return HasMany<MeasurementProfile, $this> */
    public function measurementProfiles(): HasMany
    {
        return $this->hasMany(MeasurementProfile::class);
    }

    /** @return HasMany<DeliveryAddress, $this> */
    public function deliveryAddresses(): HasMany
    {
        return $this->hasMany(DeliveryAddress::class);
    }

    /** @return HasMany<WishlistItem, $this> */
    public function wishlistItems(): HasMany
    {
        return $this->hasMany(WishlistItem::class);
    }

    /** @return HasMany<CustomRequest, $this> */
    public function customRequests(): HasMany
    {
        return $this->hasMany(CustomRequest::class);
    }

    /** @return HasMany<DesignerReview, $this> */
    public function designerReviews(): HasMany
    {
        return $this->hasMany(DesignerReview::class);
    }

    public function canReviewDesignerApplications(): bool
    {
        return $this->role->canReviewDesignerApplications();
    }

    public function hasAcceptedCurrentTerms(): bool
    {
        return $this->terms_version === config('marketplace.policy_version');
    }

    public function hasAcceptedCurrentDesignerAgreement(): bool
    {
        return $this->designer_agreement_version === config('marketplace.designer_agreement_version');
    }

    /**
     * Determine whether this customer or designer must agree to the current terms before continuing.
     * The Asonex team works under its own staff rules instead.
     */
    public function needsLegalAcceptance(): bool
    {
        if ($this->canReviewDesignerApplications()) {
            return false;
        }

        return ! $this->hasAcceptedCurrentTerms()
            || ($this->role === UserRole::Designer && ! $this->hasAcceptedCurrentDesignerAgreement());
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        $initials = Str::initials($this->name, true);

        return Str::length($initials) > 1
            ? Str::substr($initials, 0, 1).Str::substr($initials, -1)
            : $initials;
    }
}
