<?php

namespace App\Models;

use App\Enums\ProductStatus;
use App\Enums\ProductType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $designer_profile_id
 * @property int $category_id
 * @property ProductStatus $status
 * @property ProductType $type
 * @property string $name
 * @property string $slug
 * @property string $description
 * @property int $price_minor
 * @property string $currency
 * @property string|null $materials
 * @property string|null $care_instructions
 * @property int|null $production_days
 */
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

    /** @return BelongsTo<DesignerProfile, $this> */
    public function designerProfile(): BelongsTo
    {
        return $this->belongsTo(DesignerProfile::class);
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return HasMany<ProductImage, $this> */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    /** @return HasMany<ProductVariant, $this> */
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('size')->orderBy('color_name');
    }

    /** @return HasOne<ProductImage, $this> */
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
