<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\DesignerProfile;
use App\Models\User;
use App\Services\DesignerOrderWorkflow;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DesignerOrderController extends Controller
{
    public function index(Request $request): View
    {
        $profile = $this->profileFor($request);
        $selectedStatus = OrderStatus::tryFrom($request->string('status')->toString());
        $orders = $profile->orders()
            ->with([
                'order:id,order_number,payment_status,contact_name,placed_at',
                'items:id,designer_order_id,product_name,size,color_name,quantity,image_path',
            ])
            ->when($selectedStatus, fn ($query) => $query->where('status', $selectedStatus))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $statusCounts = $profile->orders()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return view('designer.orders.index', [
            'orders' => $orders,
            'selectedStatus' => $selectedStatus,
            'statusCounts' => $statusCounts,
        ]);
    }

    public function show(Request $request, string $designerOrder, DesignerOrderWorkflow $workflow): View
    {
        $profile = $this->profileFor($request);
        $order = $profile->orders()
            ->where('reference', $designerOrder)
            ->with(['order.user', 'items', 'deliveryQuote', 'fulfilment', 'review.user', 'issues', 'payouts', 'customRequest', 'designerProfile.payoutAccount', 'cancellationRequests' => fn ($query) => $query->latest()])
            ->firstOrFail();

        return view('designer.orders.show', [
            'designerOrder' => $order,
            'availableTransitions' => $workflow->availableTransitions($order),
        ]);
    }

    private function profileFor(Request $request): DesignerProfile
    {
        /** @var User $user */
        $user = $request->user();

        return $user->designerProfile()->firstOrFail();
    }
}
