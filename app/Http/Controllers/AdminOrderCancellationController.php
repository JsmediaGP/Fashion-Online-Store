<?php

namespace App\Http\Controllers;

use App\Enums\CancellationRequestStatus;
use App\Http\Requests\ReviewOrderCancellationRequest;
use App\Models\OrderCancellationRequest;
use App\Models\User;
use App\Services\OrderCancellationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AdminOrderCancellationController extends Controller
{
    public function index(Request $request): View
    {
        $selectedStatus = CancellationRequestStatus::tryFrom($request->string('status')->toString());
        $cancellationRequests = OrderCancellationRequest::query()
            ->with(['order.user', 'designerOrder.designerProfile', 'requestedBy', 'refunds'])
            ->when($selectedStatus, fn ($query) => $query->where('status', $selectedStatus))
            ->latest()
            ->paginate(20)
            ->withQueryString();
        $statusCounts = OrderCancellationRequest::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return view('admin.cancellation-requests.index', compact('cancellationRequests', 'selectedStatus', 'statusCounts'));
    }

    public function update(ReviewOrderCancellationRequest $request, OrderCancellationRequest $cancellationRequest, OrderCancellationService $service): RedirectResponse
    {
        /** @var User $administrator */
        $administrator = $request->user();
        $data = $request->validated();
        $service->review($cancellationRequest, $administrator, $data['action'], [
            'refund_amount_minor' => isset($data['refund_amount']) ? (int) round((float) $data['refund_amount'] * 100) : null,
            'resolution_note' => $data['resolution_note'] ?? null,
            'refund_reference' => $data['refund_reference'] ?? null,
        ]);

        return back()->with('status', 'Cancellation request updated.');
    }
}
