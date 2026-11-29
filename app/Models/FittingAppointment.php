<?php

namespace App\Models;

use App\Enums\FittingStatus;
use Carbon\CarbonImmutable;
use Database\Factories\FittingAppointmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $custom_request_id
 * @property FittingStatus $status
 * @property CarbonImmutable $scheduled_at
 */
#[Fillable(['custom_request_id', 'proposed_by_user_id', 'scheduled_at', 'mode', 'address', 'instructions', 'status', 'responded_at'])]
class FittingAppointment extends Model
{
    /** @use HasFactory<FittingAppointmentFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['status' => FittingStatus::class, 'scheduled_at' => 'immutable_datetime', 'responded_at' => 'immutable_datetime'];
    }

    /** @return BelongsTo<CustomRequest, $this> */
    public function customRequest(): BelongsTo
    {
        return $this->belongsTo(CustomRequest::class);
    }

    /** @return BelongsTo<User, $this> */
    public function proposedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'proposed_by_user_id');
    }
}
