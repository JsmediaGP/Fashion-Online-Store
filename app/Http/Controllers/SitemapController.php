<?php

namespace App\Http\Controllers;

use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\DesignerProfile;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    /**
     * List every public page so search engines can find new products and designers quickly.
     */
    public function __invoke(): Response
    {
        $publishedProducts = fn (Builder $query) => $query
            ->where('status', ProductStatus::Published)
            ->whereHas('designerProfile', fn (Builder $query) => $query->takingOrders());

        $pages = collect([
            ['loc' => route('home'), 'lastmod' => null],
            ...collect(['help', 'returns', 'terms', 'privacy', 'designers'])
                ->map(fn (string $page): array => ['loc' => route("policies.{$page}"), 'lastmod' => null]),
            ['loc' => route('contact.create'), 'lastmod' => null],
        ]);

        $categories = Category::query()
            ->where('is_active', true)
            ->whereHas('products', $publishedProducts)
            ->orderBy('sort_order')
            ->get(['slug', 'updated_at'])
            ->map(fn (Category $category): array => ['loc' => route('shop', ['category' => $category->slug]), 'lastmod' => $category->updated_at]);

        $designers = DesignerProfile::query()
            ->takingOrders()
            ->orderBy('id')
            ->get(['id', 'slug', 'updated_at'])
            ->map(fn (DesignerProfile $designer): array => ['loc' => route('designers.show', $designer), 'lastmod' => $designer->updated_at]);

        $products = $publishedProducts(Product::query())
            ->orderBy('id')
            ->get(['id', 'slug', 'updated_at'])
            ->map(fn (Product $product): array => ['loc' => route('products.show', $product), 'lastmod' => $product->updated_at]);

        $urls = view('sitemap', ['pages' => $pages->concat($categories)->concat($designers)->concat($products)])->render();

        return response('<?xml version="1.0" encoding="UTF-8"?>'."\n".$urls)
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
