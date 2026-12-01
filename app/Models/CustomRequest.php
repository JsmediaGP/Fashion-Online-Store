<?php

namespace App\Models;

use App\Enums\CustomRequestStatus;
use App\Enums\FabricSource;
use App\Enums\FulfilmentMethod;
use Carbon\CarbonImmutable;
use Database\Factories\CustomRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $user_id
 * @property int $designer_profile_id
 * @property int|null $measurement_profile_id
 * @property int|null $designer_order_id
 * @property int|null $accepted_quote_id
 * @property string $reference
 * @property CustomRequestStatus $status
 * @property string $outfit_type
 * @property string $description
 * @property CarbonImmutable|null $desired_date
 * @property string|null $color
 * @property FabricSource $fabric_source
 * @property int $quantity
 * @property int|null $budget_min_minor
 * @property int|null $budget_max_minor
 * @property FulfilmentMethod $fulfilment_method
 * @property string $contact_name
 * @property string $contact_email
 * @property string $contact_phone
 * @property string|null $address_line_one
 * @property string|null $address_line_two
 * @property string|null $city
 * @property string|null $state
 * @property string|null $delivery_instructions
 * @property string|null $customer_note
 * @property array{unit: string, measurements: array<string, float|int|string|null>, notes?: string|null} $measurement_snapshot
 * @property CarbonImmutable|null $submitted_at
 * @property CarbonImmutable|null $deadline_reminder_sent_at
 * @property CarbonImmutable|null $status_changed_at
 * @property CarbonImmutable|null $attention_reminder_sent_at
 * @property CarbonImmutable $created_at
 * @property-read CustomQuote|null $acceptedQuote
 * @property-read User $user
 * @property-read DesignerProfile $designerProfile
 * @property-read MeasurementProfile|null $measurementProfile
 * @property-read DesignerOrder|null $designerOrder
 */
#[Fillable([
    'user_id', 'designer_profile_id', 'measurement_profile_id', 'designer_order_id', 'accepted_quote_id',
    'reference', 'status', 'outfit_type', 'description', 'occasion', 'desired_date', 'color', 'fabric_source',
    'fabric_details', 'quantity', 'budget_min_minor', 'budget_max_minor', 'fulfilment_method', 'contact_name',
    'contact_email', 'contact_phone', 'address_line_one', 'address_line_two', 'city', 'state',
    'delivery_instructions', 'customer_note', 'measurement_snapshot', 'submitted_at', 'quoted_at',
    'accepted_at', 'declined_at', 'deadline_reminder_sent_at', 'status_changed_at', 'attention_reminder_sent_at',
])]
#[Hidden(['measurement_snapshot'])]
class CustomRequest extends Model
{
    /** @use HasFactory<CustomRequestFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::saving(function (self $customRequest): void {
            if ($customRequest->isDirty('status') && ! $customRequest->isDirty('status_changed_at')) {
                $customRequest->status_changed_at = CarbonImmutable::now();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'status' => CustomRequestStatus::class,
            'fabric_source' => FabricSource::class,
            'fulfilment_method' => FulfilmentMethod::class,
            'measurement_snapshot' => 'encrypted:array',
            'desired_date' => 'immutable_date',
            'submitted_at' => 'immutable_datetime',
            'quoted_at' => 'immutable_datetime',
            'accepted_at' => 'immutable_datetime',
            'declined_at' => 'immutable_datetime',
            'deadline_reminder_sent_at' => 'immutable_datetime',
            'status_changed_at' => 'immutable_datetime',
            'attention_reminder_sent_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<DesignerProfile, $this> */
    public function designerProfile(): BelongsTo
    {
        return $this->belongsTo(DesignerProfile::class);
    }

    /** @return BelongsTo<MeasurementProfile, $this> */
    public function measurementProfile(): BelongsTo
    {
        return $this->belongsTo(MeasurementProfile::class);
    }

    /** @return BelongsTo<DesignerOrder, $this> */
    public function designerOrder(): BelongsTo
    {
        return $this->belongsTo(DesignerOrder::class);
    }

    /** @return BelongsTo<CustomQuote, $this> */
    public function acceptedQuote(): BelongsTo
    {
        return $this->belongsTo(CustomQuote::class, 'accepted_quote_id');
    }

    /** @return HasMany<CustomRequestAttachment, $this> */
    public function attachments(): HasMany
    {
        return $this->hasMany(CustomRequestAttachment::class);
    }

    /** @return HasMany<CustomRequestMessage, $this> */
    public function messages(): HasMany
    {
        return $this->hasMany(CustomRequestMessage::class);
    }

    /** @return HasMany<CustomQuote, $this> */
    public function quotes(): HasMany
    {
        return $this->hasMany(CustomQuote::class);
    }

    /** @return HasMany<CustomProductionUpdate, $this> */
    public function productionUpdates(): HasMany
    {
        return $this->hasMany(CustomProductionUpdate::class);
    }

    /** @return HasMany<FittingAppointment, $this> */
    public function fittingAppointments(): HasMany
    {
        return $this->hasMany(FittingAppointment::class);
    }

    /**
     * The promised completion date, or the date the customer asked for.
     */
    public function dueDate(): ?CarbonImmutable
    {
        return $this->acceptedQuote->expected_completion_date ?? $this->desired_date;
    }

    public function formattedBudget(): ?string
    {
        if ($this->budget_min_minor === null && $this->budget_max_minor === null) {
            return null;
        }
        if ($this->budget_min_minor === $this->budget_max_minor || $this->budget_max_minor === null) {
            return '₦'.number_format($this->budget_min_minor / 100);
        }

        return '₦'.number_format($this->budget_min_minor / 100).' – ₦'.number_format($this->budget_max_minor / 100);
    }
}
