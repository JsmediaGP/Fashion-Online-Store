<?php

namespace App\Services;

use App\Enums\ProductType;
use App\Models\DesignerProfile;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Str;

/**
 * Builds the schema.org details that let Google show Asonex pages with prices, stock, ratings and breadcrumbs.
 */
class StructuredData
{
    /**
     * @return array<string, mixed>
     */
    public function organization(): array
    {
        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => config('app.name'),
            'url' => route('home'),
            'logo' => asset('images/brand/icon-512.png'),
            'email' => config('marketplace.support_email'),
            'sameAs' => config('marketplace.social_profiles') ?: null,
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function product(Product $product): array
    {
        $designer = $product->designerProfile;
        $prices = $product->variants
            ->where('is_active', true)
            ->map(fn (ProductVariant $variant): int => $variant->price_minor ?? $product->price_minor);
        $lowestPrice = (int) ($prices->min() ?? $product->price_minor);
        $highestPrice = (int) ($prices->max() ?? $product->price_minor);
        $offer = [
            'url' => route('products.show', $product),
            'priceCurrency' => $product->currency,
            'availability' => 'https://schema.org/'.$this->availability($product),
            'itemCondition' => 'https://schema.org/NewCondition',
            'seller' => ['@type' => 'Organization', 'name' => $designer->brand_name],
        ];
        $offer += $lowestPrice === $highestPrice
            ? ['@type' => 'Offer', 'price' => $this->price($lowestPrice)]
            : ['@type' => 'AggregateOffer', 'lowPrice' => $this->price($lowestPrice), 'highPrice' => $this->price($highestPrice), 'offerCount' => $prices->count()];

        $item = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->name,
            'description' => Str::limit($product->description, 5000),
            'url' => route('products.show', $product),
            'image' => $product->images->map(fn ($image): string => asset('storage/'.$image->path))->values()->all() ?: null,
            'sku' => $product->slug,
            'category' => $product->category->name,
            'material' => $product->materials,
            'brand' => ['@type' => 'Brand', 'name' => $designer->brand_name],
            'offers' => $offer,
        ]);

        if ((int) $product->reviews_count > 0) {
            $item['aggregateRating'] = [
                '@type' => 'AggregateRating',
                'ratingValue' => round((float) $product->reviews_avg_rating, 1),
                'reviewCount' => (int) $product->reviews_count,
            ];
        }

        return [$item, $this->breadcrumbs([
            ['Shop', route('shop')],
            [$product->category->name, route('shop', ['category' => $product->category->slug])],
            [$product->name, route('products.show', $product)],
        ])];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function designer(DesignerProfile $designerProfile): array
    {
        $image = $designerProfile->logo_path ?? $designerProfile->cover_image_path;

        return [array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => $designerProfile->brand_name,
            'description' => $designerProfile->bio ? Str::limit($designerProfile->bio, 5000) : null,
            'url' => route('designers.show', $designerProfile),
            'logo' => $image ? asset('storage/'.$image) : null,
            'address' => array_filter([
                '@type' => 'PostalAddress',
                'addressLocality' => $designerProfile->city,
                'addressRegion' => $designerProfile->state,
                'addressCountry' => 'NG',
            ]),
            'sameAs' => $designerProfile->instagram_handle
                ? ['https://www.instagram.com/'.ltrim($designerProfile->instagram_handle, '@')]
                : null,
        ]), $this->breadcrumbs([
            ['Shop', route('shop')],
            [$designerProfile->brand_name, route('designers.show', $designerProfile)],
        ])];
    }

    /**
     * @param  list<array{0: string, 1: string}>  $trail  Each page's name and link, from the top level down.
     * @return array<string, mixed>
     */
    private function breadcrumbs(array $trail): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => collect($trail)->map(fn (array $page, int $index): array => [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $page[0],
                'item' => $page[1],
            ])->all(),
        ];
    }

    private function availability(Product $product): string
    {
        if (! $product->designerProfile->is_accepting_orders) {
            return 'OutOfStock';
        }

        if ($product->type === ProductType::MadeToOrder) {
            return 'MadeToOrder';
        }

        return $product->variants->contains(fn (ProductVariant $variant): bool => $variant->is_active && $variant->stock_quantity > 0)
            ? 'InStock'
            : 'OutOfStock';
    }

    private function price(int $minor): string
    {
        return number_format($minor / 100, 2, '.', '');
    }
}
