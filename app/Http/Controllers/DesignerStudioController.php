<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DesignerStudioController extends Controller
{
    public function __invoke(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $profile = $user->designerProfile()->firstOrFail();

        return view('designer.studio', [
            'profile' => $profile,
            'productsCount' => $profile->products()->count(),
            'hasProducts' => $profile->products()->exists(),
            'openOrdersCount' => $profile->orders()
                ->whereNotIn('status', [OrderStatus::Delivered, OrderStatus::Cancelled])
                ->count(),
            'activeCustomRequestsCount' => $profile->customRequests()
                ->whereNotIn('status', ['completed', 'declined', 'cancelled'])
                ->count(),
            'paidSalesMinor' => (int) $profile->orders()
                ->whereHas('order', fn ($query) => $query->where('payment_status', PaymentStatus::Paid))
                ->sum('total_minor'),
            'recentOrders' => $profile->orders()
                ->with('order:id,order_number,contact_name,placed_at')
                ->latest()
                ->limit(4)
                ->get(),
        ]);
    }
}
