<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $order_issue_id
 * @property string $kind
 * @property string $path
 * @property string $original_name
 * @property string $mime
 * @property-read OrderIssue $issue
 */
#[Fillable(['order_issue_id', 'uploaded_by_user_id', 'kind', 'path', 'original_name', 'mime'])]
class OrderIssueAttachment extends Model
{
    /** @return BelongsTo<OrderIssue, $this> */
    public function issue(): BelongsTo
    {
        return $this->belongsTo(OrderIssue::class, 'order_issue_id');
    }
}
