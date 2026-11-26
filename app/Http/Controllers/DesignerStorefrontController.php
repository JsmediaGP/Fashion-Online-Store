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
            ->with(['category', 'primaryImage'])
            ->latest('published_at')]);

        return view('designers.show', compact('designerProfile'));
    }
}
