<?php

namespace App\Models;

use Database\Factories\MeasurementProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property string $unit
 * @property array<string, float|int|string|null> $measurements
 * @property string|null $notes
 * @property bool $is_default
 * @property-read User $user
 */
#[Fillable(['user_id', 'name', 'unit', 'measurements', 'notes', 'is_default'])]
#[Hidden(['measurements', 'notes'])]
class MeasurementProfile extends Model
{
    /** @use HasFactory<MeasurementProfileFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['measurements' => 'encrypted:array', 'notes' => 'encrypted', 'is_default' => 'boolean'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
