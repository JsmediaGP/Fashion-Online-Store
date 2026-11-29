<?php

namespace App\Models;

use Database\Factories\CustomRequestAttachmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $custom_request_id
 * @property string $path
 * @property string $original_name
 * @property string $mime
 * @property-read CustomRequest $customRequest
 */
#[Fillable(['custom_request_id', 'uploaded_by_user_id', 'kind', 'path', 'original_name', 'mime', 'size'])]
class CustomRequestAttachment extends Model
{
    /** @use HasFactory<CustomRequestAttachmentFactory> */
    use HasFactory;

    /** @return BelongsTo<CustomRequest, $this> */
    public function customRequest(): BelongsTo
    {
        return $this->belongsTo(CustomRequest::class);
    }

    /** @return BelongsTo<User, $this> */
    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_user_id');
    }
}
