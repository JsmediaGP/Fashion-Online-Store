<?php

namespace App\Models;

use App\Enums\IdentityDocument;
use App\Enums\PayoutAccountStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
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
 * @property IdentityDocument $identity_document
 * @property string $document_path
 * @property string $document_original_name
 * @property string $document_mime
 * @property PayoutAccountStatus $status
 * @property string|null $review_note
 * @property string|null $recipient_code
 * @property CarbonImmutable|null $identity_verified_at
 * @property bool $verified_automatically
 * @property-read DesignerProfile $designerProfile
 */
#[Fillable([
    'designer_profile_id', 'bank_code', 'bank_name', 'account_number', 'account_last_four', 'account_name',
    'identity_document', 'document_path', 'document_original_name', 'document_mime', 'status', 'review_note',
    'recipient_code', 'reviewed_by_user_id', 'reviewed_at', 'identity_verified_at', 'verified_automatically',
])]
#[Hidden(['account_number', 'recipient_code', 'document_path'])]
class DesignerPayoutAccount extends Model
{
    protected function casts(): array
    {
        return [
            'account_number' => 'encrypted',
            'identity_document' => IdentityDocument::class,
            'status' => PayoutAccountStatus::class,
            'reviewed_at' => 'immutable_datetime',
            'identity_verified_at' => 'immutable_datetime',
            'verified_automatically' => 'boolean',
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

    public function isIdentityVerified(): bool
    {
        return $this->isVerified() && $this->identity_verified_at !== null;
    }

    public function maskedNumber(): string
    {
        return '••••••'.$this->account_last_four;
    }
}
