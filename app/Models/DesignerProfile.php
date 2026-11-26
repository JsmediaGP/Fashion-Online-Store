<?php

namespace App\Models;

use App\Enums\DesignerProfileStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id', 'designer_application_id', 'status', 'brand_name', 'slug', 'bio',
    'city', 'state', 'categories', 'approved_at',
])]
class DesignerProfile extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => DesignerProfileStatus::class,
            'categories' => 'array',
            'approved_at' => 'immutable_datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(DesignerApplication::class, 'designer_application_id');
    }
}
