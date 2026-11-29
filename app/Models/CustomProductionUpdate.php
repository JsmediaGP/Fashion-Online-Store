<?php

namespace App\Models;

use App\Enums\ProductionStage;
use Database\Factories\CustomProductionUpdateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $custom_request_id
 * @property ProductionStage $stage
 * @property string|null $image_path
 * @property string|null $image_original_name
 * @property string|null $image_mime
 * @property-read CustomRequest $customRequest
 */
#[Fillable(['custom_request_id', 'user_id', 'stage', 'message', 'image_path', 'image_original_name', 'image_mime', 'customer_action_required'])]
class CustomProductionUpdate extends Model
{
    /** @use HasFactory<CustomProductionUpdateFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['stage' => ProductionStage::class, 'customer_action_required' => 'boolean'];
    }

    /** @return BelongsTo<CustomRequest, $this> */
    public function customRequest(): BelongsTo
    {
        return $this->belongsTo(CustomRequest::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
