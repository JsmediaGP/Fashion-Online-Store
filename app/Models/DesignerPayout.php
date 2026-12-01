<?php

namespace App\Models;

use App\Enums\PayoutKind;
use App\Enums\TransferStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $reference
 * @property int $designer_profile_id
 * @property int $designer_order_id
 * @property PayoutKind $kind
 * @property TransferStatus $status
 * @property int $amount_minor
 * @property string|null $bank_name
 * @property string|null $account_last_four
 * @property string|null $transfer_code
 * @property string|null $note
 * @property-read DesignerProfile $designerProfile
 * @property-read DesignerOrder $designerOrder
 */
#[Fillable([
    'reference', 'designer_profile_id', 'designer_order_id', 'kind', 'status', 'amount_minor', 'bank_name',
    'account_last_four', 'account_name', 'transfer_code', 'note', 'approved_by_user_id', 'approved_at', 'paid_at',
])]
class DesignerPayout extends Model
{
    protected function casts(): array
    {
        return [
            'kind' => PayoutKind::class,
            'status' => TransferStatus::class,
            'approved_at' => 'immutable_datetime',
            'paid_at' => 'immutable_datetime',
        ];
    }

    /** @param Builder<DesignerPayout> $query */
    public function scopeLive(Builder $query): void
    {
        $query->whereIn('status', [TransferStatus::PendingApproval, TransferStatus::Processing, TransferStatus::Paid]);
    }

    /** @return BelongsTo<DesignerProfile, $this> */
    public function designerProfile(): BelongsTo
    {
        return $this->belongsTo(DesignerProfile::class);
    }

    /** @return BelongsTo<DesignerOrder, $this> */
    public function designerOrder(): BelongsTo
    {
        return $this->belongsTo(DesignerOrder::class);
    }

    /** @return BelongsTo<User, $this> */
    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by_user_id');
    }

    public function formattedAmount(): string
    {
        return '₦'.number_format($this->amount_minor / 100, 2);
    }
}
