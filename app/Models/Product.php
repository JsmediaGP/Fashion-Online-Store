<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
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
 * @property string|null $takedown_reason
 * @property CarbonImmutable|null $featured_at
 */
#[Fillable([
    'designer_profile_id', 'category_id', 'status', 'type', 'name', 'slug',
    'description', 'price_minor', 'currency', 'materials', 'care_instructions',
    'production_days', 'published_at', 'taken_down_at', 'takedown_reason', 'featured_at',
])]
class Product extends Model
{
    /**
     * Whether shoppers can find and open this product right now.
     */
    public function isVisibleInShop(): bool
    {
        return $this->status === ProductStatus::Published && $this->designerProfile->canTakeOrders();
    }

    protected function casts(): array
    {
        return [
            'featured_at' => 'immutable_datetime',
            'status' => ProductStatus::class,
            'type' => ProductType::class,
            'published_at' => 'immutable_datetime',
            'taken_down_at' => 'immutable_datetime',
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

    /** @return HasMany<OrderItem, $this> */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** @return HasMany<OrderItem, $this> */
    public function paidOrderItems(): HasMany
    {
        return $this->orderItems()->whereHas(
            'designerOrder.order',
            fn (Builder $query): Builder => $query->where('payment_status', PaymentStatus::Paid),
        );
    }

    /** @return HasMany<ProductReview, $this> */
    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class);
    }

    public function formattedPrice(): string
    {
        return '₦'.number_format($this->price_minor / 100, 2);
    }

    public function formattedPriceRange(): string
    {
        $variants = $this->relationLoaded('variants')
            ? $this->variants
            : $this->variants()->where('is_active', true)->get();
        $prices = $variants
            ->where('is_active', true)
            ->map(fn (ProductVariant $variant): int => $variant->price_minor ?? $this->price_minor);

        if ($prices->isEmpty()) {
            return $this->formattedPrice();
        }

        $minimumPrice = (int) $prices->min();
        $maximumPrice = (int) $prices->max();

        if ($minimumPrice === $maximumPrice) {
            return '₦'.number_format($minimumPrice / 100, 2);
        }

        return '₦'.number_format($minimumPrice / 100, 2).' – ₦'.number_format($maximumPrice / 100, 2);
    }

    public function totalStock(): int
    {
        return (int) $this->variants()->where('is_active', true)->sum('stock_quantity');
    }
}
