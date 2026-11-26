<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function effectivePriceMinor(): int
    {
        return $this->price_minor ?? $this->product->price_minor;
    }

    public function isLowStock(): bool
    {
        return $this->stock_quantity <= $this->low_stock_threshold;
    }
}
