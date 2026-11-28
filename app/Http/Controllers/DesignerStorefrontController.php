<?php

namespace App\Http\Controllers;

use App\Enums\DesignerProfileStatus;
use App\Enums\ProductStatus;
use App\Models\DesignerProfile;
use Illuminate\Contracts\View\View;

class DesignerStorefrontController extends Controller
{
    public function show(DesignerProfile $designerProfile): View
    {
        abort_unless(
            $designerProfile->status === DesignerProfileStatus::Active && $designerProfile->is_published,
            404,
        );

        $designerProfile->load(['products' => fn ($query) => $query
            ->where('status', ProductStatus::Published)
            ->withCount('reviews')
            ->withAvg('reviews', 'rating')
            ->withSum('paidOrderItems as sold_count', 'quantity')
            ->with(['designerProfile', 'category', 'images', 'variants' => fn ($query) => $query->where('is_active', true)])
            ->latest('published_at'), 'reviews' => fn ($query) => $query
            ->with('user:id,name')
            ->latest('published_at')
            ->limit(6)])
            ->loadCount('reviews')
            ->loadAvg('reviews', 'rating');

        return view('designers.show', compact('designerProfile'));
    }
}
