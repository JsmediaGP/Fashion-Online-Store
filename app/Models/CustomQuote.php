<?php

namespace App\Models;

use App\Enums\CustomQuoteStatus;
use Carbon\CarbonImmutable;
use Database\Factories\CustomQuoteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $custom_request_id
 * @property CustomQuoteStatus $status
 * @property int $version
 * @property array<int, array{description: string, amount_minor: int}> $line_items
 * @property int $subtotal_minor
 * @property int $production_days
 * @property Carbon $expires_at
 * @property CarbonImmutable|null $expected_completion_date
 * @property-read CustomRequest $customRequest
 */
#[Fillable(['custom_request_id', 'designer_profile_id', 'version', 'status', 'line_items', 'subtotal_minor', 'production_days', 'expected_completion_date', 'expires_at', 'notes', 'accepted_at', 'reminder_sent_at'])]
class CustomQuote extends Model
{
    /** @use HasFactory<CustomQuoteFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => CustomQuoteStatus::class,
            'line_items' => 'array',
            'expected_completion_date' => 'immutable_date',
            'expires_at' => 'immutable_datetime',
            'accepted_at' => 'immutable_datetime',
            'reminder_sent_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<CustomRequest, $this> */
    public function customRequest(): BelongsTo
    {
        return $this->belongsTo(CustomRequest::class);
    }

    /** @return BelongsTo<DesignerProfile, $this> */
    public function designerProfile(): BelongsTo
    {
        return $this->belongsTo(DesignerProfile::class);
    }

    public function formattedSubtotal(): string
    {
        return '₦'.number_format($this->subtotal_minor / 100, 2);
    }
}
