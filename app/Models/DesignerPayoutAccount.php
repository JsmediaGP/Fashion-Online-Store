<?php

namespace App\Models;

use App\Enums\PayoutAccountStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $designer_profile_id
 * @property string $bank_code
 * @property string $bank_name
 * @property string $account_number
 * @property string $account_last_four
 * @property string $account_name
 * @property bool $name_matches
 * @property PayoutAccountStatus $status
 * @property string|null $review_note
 * @property string|null $recipient_code
 * @property CarbonImmutable|null $reviewed_at
 * @property bool $verified_automatically
 * @property-read DesignerProfile $designerProfile
 */
#[Fillable([
    'designer_profile_id', 'bank_code', 'bank_name', 'account_number', 'account_last_four', 'account_name', 'name_matches',
    'status', 'review_note', 'recipient_code', 'reviewed_by_user_id', 'reviewed_at', 'verified_automatically',
])]
#[Hidden(['account_number', 'recipient_code'])]
class DesignerPayoutAccount extends Model
{
    protected function casts(): array
    {
        return [
            'account_number' => 'encrypted',
            'status' => PayoutAccountStatus::class,
            'reviewed_at' => 'immutable_datetime',
            'verified_automatically' => 'boolean',
            'name_matches' => 'boolean',
        ];
    }

    /** @return BelongsTo<DesignerProfile, $this> */
    public function designerProfile(): BelongsTo
    {
        return $this->belongsTo(DesignerProfile::class);
    }

    public function isVerified(): bool
    {
        return $this->status === PayoutAccountStatus::Verified;
    }

    /**
     * Details an administrator should look at: old details still waiting for a check,
     * or verified details whose bank name differs from the designer and nobody has looked at yet.
     *
     * @param  Builder<DesignerPayoutAccount>  $query
     */
    public function scopeNeedsAdministratorLook(Builder $query): void
    {
        $query->where(fn (Builder $query) => $query
            ->where('status', PayoutAccountStatus::Pending)
            ->orWhere(fn (Builder $query) => $query
                ->where('status', PayoutAccountStatus::Verified)
                ->where('name_matches', false)
                ->whereNull('reviewed_at')));
    }

    public function maskedNumber(): string
    {
        return '••••••'.$this->account_last_four;
    }
}
