<?php

namespace App\Http\Controllers;

use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ShopController extends Controller
{
    public function __invoke(Request $request): View
    {
        $filters = $this->filters($request);
        $products = $this->publishedProducts()
            ->withCount('reviews')
            ->withAvg('reviews', 'rating')
            ->withSum('paidOrderItems as sold_count', 'quantity')
            ->with(['designerProfile', 'category', 'images', 'variants' => fn ($query) => $query->where('is_active', true)])
            ->when($filters['q'] !== '', function (Builder $query) use ($filters): void {
                $search = '%'.$filters['q'].'%';
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', $search)
                        ->orWhere('description', 'like', $search)
                        ->orWhereHas('designerProfile', fn (Builder $query) => $query->where('brand_name', 'like', $search));
                });
            })
            ->when($filters['category'] !== '', fn (Builder $query) => $query->whereHas('category', fn (Builder $query) => $query->where('slug', $filters['category'])->where('is_active', true)))
            ->when($filters['type'] !== '', fn (Builder $query) => $query->where('type', $filters['type']))
            ->when($filters['size'] !== '', fn (Builder $query) => $query->whereHas('variants', fn (Builder $query) => $query->where('is_active', true)->where('size', $filters['size'])))
            ->when($filters['color'] !== '', fn (Builder $query) => $query->whereHas('variants', fn (Builder $query) => $query->where('is_active', true)->where('color_name', $filters['color'])))
            ->when($filters['min_price'] !== null, fn (Builder $query) => $query->where('price_minor', '>=', $filters['min_price'] * 100))
            ->when($filters['max_price'] !== null, fn (Builder $query) => $query->where('price_minor', '<=', $filters['max_price'] * 100))
            ->when($filters['in_stock'], fn (Builder $query) => $query->whereHas('designerProfile', fn (Builder $query) => $query->where('is_accepting_orders', true))->where(function (Builder $query): void {
                $query->where('type', ProductType::MadeToOrder)
                    ->orWhereHas('variants', fn (Builder $query) => $query->where('is_active', true)->where('stock_quantity', '>', 0));
            }));

        match ($filters['sort']) {
            'price_low' => $products->orderBy('price_minor'),
            'price_high' => $products->orderByDesc('price_minor'),
            'name' => $products->orderBy('name'),
            default => $products->latest('published_at'),
        };

        $products = $products->paginate(12)->withQueryString();
        $categories = Category::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();
        $variantOptions = ProductVariant::query()
            ->select(['size', 'color_name', 'color_hex'])
            ->where('is_active', true)
            ->whereHas('product', fn (Builder $query) => $this->applyPublishedScope($query))
            ->get();
        $sizes = $variantOptions->pluck('size')->unique()->sortBy(fn (string $size) => array_search($size, ['XXS', 'XS', 'S', 'M', 'L', 'XL', 'XXL', '3XL', '4XL', 'One Size'], true))->values();
        $colours = $variantOptions->unique('color_name')->sortBy('color_name')->values();

        $isUnfiltered = $filters['q'] === '' && $filters['category'] === '' && $filters['type'] === '' && $filters['size'] === '' && $filters['color'] === ''
            && $filters['min_price'] === null && $filters['max_price'] === null && ! $filters['in_stock'] && $products->onFirstPage();
        $featured = $isUnfiltered
            ? $this->publishedProducts()
                ->whereNotNull('featured_at')
                ->withCount('reviews')
                ->withAvg('reviews', 'rating')
                ->withSum('paidOrderItems as sold_count', 'quantity')
                ->with(['designerProfile', 'category', 'images', 'variants' => fn ($query) => $query->where('is_active', true)])
                ->latest('featured_at')
                ->limit(8)
                ->get()
            : collect();

        return view('shop.index', compact('products', 'categories', 'sizes', 'colours', 'filters', 'featured'));
    }

    /** @return array{q: string, category: string, type: string, size: string, color: string, min_price: ?int, max_price: ?int, in_stock: bool, sort: string} */
    private function filters(Request $request): array
    {
        $text = fn (string $key): string => $this->textQuery($request, $key);
        $type = $text('type');
        $sort = $text('sort');

        return [
            'q' => Str::limit($text('q'), 100, ''),
            'category' => Str::limit($text('category'), 100, ''),
            'type' => in_array($type, array_column(ProductType::cases(), 'value'), true) ? $type : '',
            'size' => Str::limit($text('size'), 30, ''),
            'color' => Str::limit($text('color'), 60, ''),
            'min_price' => $this->positiveInteger($request->query('min_price')),
            'max_price' => $this->positiveInteger($request->query('max_price')),
            'in_stock' => $request->boolean('in_stock'),
            'sort' => in_array($sort, ['newest', 'price_low', 'price_high', 'name'], true) ? $sort : 'newest',
        ];
    }

    /** @return Builder<Product> */
    private function publishedProducts(): Builder
    {
        return $this->applyPublishedScope(Product::query());
    }

    /**
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    private function applyPublishedScope(Builder $query): Builder
    {
        return $query
            ->where('status', ProductStatus::Published)
            ->whereHas('designerProfile', fn (Builder $query) => $query->takingOrders());
    }

    private function positiveInteger(mixed $value): ?int
    {
        return is_numeric($value) && $value >= 0 ? (int) min($value, 1_000_000_000) : null;
    }
}
