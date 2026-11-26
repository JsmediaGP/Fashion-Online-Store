<?php

namespace App\Models;

use App\Enums\ProductStatus;
use App\Enums\ProductType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'designer_profile_id', 'category_id', 'status', 'type', 'name', 'slug',
    'description', 'price_minor', 'currency', 'materials', 'care_instructions',
    'production_days', 'published_at',
])]
class Product extends Model
{
    protected function casts(): array
    {
        return [
            'status' => ProductStatus::class,
            'type' => ProductType::class,
            'published_at' => 'immutable_datetime',
        ];
    }

    public function designerProfile(): BelongsTo
    {
        return $this->belongsTo(DesignerProfile::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('size')->orderBy('color_name');
    }

    public function primaryImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)->where('is_primary', true);
    }

    public function formattedPrice(): string
    {
        return '₦'.number_format($this->price_minor / 100, 2);
    }

    public function totalStock(): int
    {
        return (int) $this->variants()->where('is_active', true)->sum('stock_quantity');
    }
}
