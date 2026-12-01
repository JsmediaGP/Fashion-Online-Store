<?php

namespace App\Models;

use App\Enums\LedgerEntryType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * A permanent money movement. Mistakes are corrected with a new entry, never by editing.
 *
 * @property int $id
 * @property LedgerEntryType $type
 * @property int $amount_minor
 * @property int $balance_after_minor
 * @property string $description
 */
#[Fillable([
    'designer_profile_id', 'designer_order_id', 'designer_payout_id', 'entry_key', 'type', 'amount_minor',
    'balance_after_minor', 'description',
])]
class DesignerLedgerEntry extends Model
{
    public const UPDATED_AT = null;

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Ledger entries cannot be changed.'));
        static::deleting(fn () => throw new LogicException('Ledger entries cannot be deleted.'));
    }

    protected function casts(): array
    {
        return ['type' => LedgerEntryType::class];
    }

    /** @return BelongsTo<DesignerOrder, $this> */
    public function designerOrder(): BelongsTo
    {
        return $this->belongsTo(DesignerOrder::class);
    }

    /** @return BelongsTo<DesignerPayout, $this> */
    public function payout(): BelongsTo
    {
        return $this->belongsTo(DesignerPayout::class, 'designer_payout_id');
    }
}
