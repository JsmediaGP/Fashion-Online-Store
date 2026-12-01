<?php

namespace App\Services\Products;

use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Models\AuditLog;
use App\Models\DesignerProfile;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProductService
{
    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $images
     */
    public function save(
        User $actor,
        DesignerProfile $designerProfile,
        ?Product $product,
        array $data,
        array $images,
        bool $publish,
        ?string $ipAddress,
    ): Product {
        return DB::transaction(function () use ($actor, $designerProfile, $product, $data, $images, $publish, $ipAddress): Product {
            $product ??= new Product([
                'designer_profile_id' => $designerProfile->id,
                'currency' => 'NGN',
                'status' => ProductStatus::Draft,
            ]);

            abort_unless($product->designer_profile_id === $designerProfile->id, 403);

            if ($product->exists && ! Product::query()->lockForUpdate()->findOrFail($product->id)->status->canBeEdited()) {
                throw ValidationException::withMessages(['form.name' => 'This product can no longer be edited.']);
            }

            if ($publish) {
                $designerProfile->ensurePayoutDetails('form.name');
            }

            $product->fill([
                'category_id' => $data['categoryId'],
                'type' => $data['type'],
                'name' => $data['name'],
                'slug' => $this->uniqueSlug($data['name'], $product->id),
                'description' => $data['description'],
                'price_minor' => (int) round(((float) $data['price']) * 100),
                'materials' => $data['materials'] ?: null,
                'care_instructions' => $data['careInstructions'] ?: null,
                'production_days' => $data['productionDays'] ?: null,
                'status' => $publish ? ProductStatus::Published : ProductStatus::Draft,
                'published_at' => $publish ? now() : null,
            ])->save();

            $this->storeImages($product, $images);
            $this->syncVariants($product, $data['variants']);

            if ($publish) {
                AuditLog::create([
                    'actor_id' => $actor->id,
                    'event' => 'product.published',
                    'auditable_type' => $product->getMorphClass(),
                    'auditable_id' => $product->id,
                    'ip_address' => $ipAddress,
                ]);
            }

            return $product->load(['images', 'variants']);
        });
    }

    /** @param array<int, UploadedFile> $images */
    public function storeImages(Product $product, array $images): Product
    {
        $nextOrder = (int) $product->images()->max('sort_order') + 1;

        foreach ($images as $index => $image) {
            $path = $image->store('products/'.$product->id, 'public');
            $product->images()->create([
                'path' => $path,
                'alt_text' => $product->name,
                'sort_order' => $nextOrder + $index,
                'is_primary' => ! $product->images()->exists(),
            ]);
        }

        return $product->load('images');
    }

    public function removeImage(Product $product, ProductImage $image): Product
    {
        abort_unless($image->product_id === $product->id, 404);

        Storage::disk('public')->delete($image->path);
        $image->delete();

        $firstImage = $product->images()->orderBy('sort_order')->first();
        if ($firstImage && ! $product->images()->where('is_primary', true)->exists()) {
            $firstImage->update(['is_primary' => true]);
        }

        return $product->load('images');
    }

    /** @param array<int, array<string, mixed>> $variants */
    private function syncVariants(Product $product, array $variants): void
    {
        if ($product->type !== ProductType::ReadyToWear) {
            $product->variants()->delete();

            return;
        }

        $retainedVariantIds = [];

        foreach ($variants as $variantData) {
            $variantId = filled($variantData['id'] ?? null) ? (int) $variantData['id'] : null;
            $variant = $variantId
                ? ProductVariant::query()->whereBelongsTo($product)->findOrFail($variantId)
                : new ProductVariant;

            if (! $variant->exists) {
                $variant->product()->associate($product);
            }

            $variant->fill([
                'size' => $variantData['size'],
                'color_name' => trim($variantData['color_name']),
                'color_hex' => $variantData['color_hex'] ?: null,
                'sku' => filled($variantData['sku'] ?? null)
                    ? Str::upper($variantData['sku'])
                    : $this->uniqueSku($product, $variantData['size'], $variantData['color_name'], $variant->id),
                'price_minor' => filled($variantData['price'] ?? null) ? (int) round(((float) $variantData['price']) * 100) : null,
                'stock_quantity' => $variantData['stock_quantity'],
                'low_stock_threshold' => $variantData['low_stock_threshold'],
                'weight_grams' => $variantData['weight_grams'] ?: null,
                'is_active' => true,
            ])->save();

            $retainedVariantIds[] = $variant->id;
        }

        $product->variants()->whereNotIn('id', $retainedVariantIds)->delete();
    }

    private function uniqueSku(Product $product, string $size, string $color, ?int $exceptId): string
    {
        $base = Str::upper(Str::slug(Str::limit($product->slug, 18, '').'-'.$size.'-'.$color));
        $sku = $base;
        $suffix = 2;

        while ($product->variants()->when($exceptId, fn ($query) => $query->whereKeyNot($exceptId))->where('sku', $sku)->exists()) {
            $sku = $base.'-'.$suffix++;
        }

        return $sku;
    }

    private function uniqueSlug(string $name, ?int $exceptId): string
    {
        $base = Str::slug($name) ?: 'product';
        $slug = $base;
        $suffix = 2;

        while (Product::query()->when($exceptId, fn ($query) => $query->whereKeyNot($exceptId))->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
