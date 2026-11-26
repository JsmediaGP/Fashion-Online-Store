<?php

namespace App\Models;

use App\Enums\DesignerProfileStatus;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $product_id
 * @property string $sku
 * @property string $size
 * @property string $color_name
 * @property string|null $color_hex
 * @property int|null $price_minor
 * @property int $stock_quantity
 * @property int $low_stock_threshold
 * @property int|null $weight_grams
 * @property bool $is_active
 */
#[Fillable([
    'product_id', 'sku', 'size', 'color_name', 'color_hex', 'price_minor',
    'stock_quantity', 'low_stock_threshold', 'weight_grams', 'is_active',
])]
class ProductVariant extends Model
{
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @return HasMany<CartItem, $this> */
    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function effectivePriceMinor(): int
    {
        return $this->price_minor ?? $this->product->price_minor;
    }

    public function isLowStock(): bool
    {
        return $this->stock_quantity <= $this->low_stock_threshold;
    }

    public function isAvailableForSale(): bool
    {
        return $this->is_active
            && $this->product->type === ProductType::ReadyToWear
            && $this->product->status === ProductStatus::Published
            && $this->product->designerProfile->status === DesignerProfileStatus::Active
            && $this->product->designerProfile->is_published;
    }

    public function canAddToCart(): bool
    {
        return $this->isAvailableForSale() && $this->stock_quantity > 0;
    }
}
