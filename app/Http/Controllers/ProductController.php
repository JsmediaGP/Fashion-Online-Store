<?php

namespace App\Http\Controllers;

use App\Enums\ProductStatus;
use App\Models\Product;
use Illuminate\Contracts\View\View;

class ProductController extends Controller
{
    public function show(Product $product): View
    {
        $product->load(['designerProfile', 'category', 'images', 'variants' => fn ($query) => $query->where('is_active', true)])
            ->loadCount('reviews')
            ->loadAvg('reviews', 'rating')
            ->loadSum('paidOrderItems as sold_count', 'quantity');

        abort_unless(
            $product->status === ProductStatus::Published
            && $product->designerProfile->canTakeOrders(),
            404,
        );

        return view('products.show', compact('product'));
    }
}
