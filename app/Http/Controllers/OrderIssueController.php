<?php

namespace App\Http\Controllers;

use App\Enums\IssueReason;
use App\Enums\IssueStatus;
use App\Enums\UserRole;
use App\Http\Requests\StoreOrderIssueRequest;
use App\Models\AuditLog;
use App\Models\DesignerOrder;
use App\Models\OrderIssue;
use App\Models\User;
use App\Services\OrderIssueService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class OrderIssueController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $selectedStatus = IssueStatus::tryFrom($this->textQuery($request, 'status'));
        $query = OrderIssue::query()->when(! $user->canReviewDesignerApplications(), fn ($query) => $user->role === UserRole::Designer
            ? $query->whereHas('designerOrder', fn ($query) => $query->where('designer_profile_id', $user->designerProfile?->id))
            : $query->whereHas('order', fn ($query) => $query->where('user_id', $user->id)));
        $statusCounts = (clone $query)->selectRaw('status, count(*) as aggregate')->groupBy('status')->pluck('aggregate', 'status');

        return view('issues.index', [
            'issues' => $query->with(['designerOrder:id,reference,designer_brand_name', 'order:id,order_number,contact_name', 'item:id,product_name'])
                ->when($selectedStatus, fn ($query) => $query->where('status', $selectedStatus))
                ->latest('id')
                ->paginate(15)
                ->withQueryString(),
            'selectedStatus' => $selectedStatus,
            'statusCounts' => $statusCounts,
            'user' => $user,
        ]);
    }

    public function create(Request $request, string $designerOrder): View
    {
        $order = $this->customerDesignerOrder($request, $designerOrder);
        abort_unless($order->canReportIssue(), 404);
        $isCustomWork = $order->isCustomWork();
        $isLateReport = ! $order->reportWindowIsOpen();

        return view('issues.create', [
            'designerOrder' => $order,
            'isLateReport' => $isLateReport,
            'options' => collect(IssueReason::availableFor($isCustomWork, $isLateReport))->map(fn (IssueReason $reason): array => [
                'value' => $reason->value,
                'label' => $reason->label(),
                'explanation' => $reason->explanation(),
                'remedies' => array_map(fn ($remedy): array => ['value' => $remedy->value, 'label' => $remedy->label()], $reason->remedies($isCustomWork)),
            ]),
        ]);
    }

    public function store(StoreOrderIssueRequest $request, string $designerOrder, OrderIssueService $issues): RedirectResponse
    {
        /** @var User $customer */
        $customer = $request->user();
        $order = $this->customerDesignerOrder($request, $designerOrder);
        $issue = $issues->open($order, $customer, [
            'reason' => $request->string('reason')->toString(),
            'remedy' => $request->string('remedy')->toString(),
            'description' => $request->string('description')->toString(),
            'order_item_id' => $request->filled('order_item_id') ? $request->integer('order_item_id') : null,
        ], array_values($request->file('photos', [])));

        return to_route('issues.show', $issue)->with('status', 'Your report was sent to the designer.');
    }

    public function show(Request $request, OrderIssue $issue): View
    {
        Gate::authorize('view', $issue);

        /** @var User $user */
        $user = $request->user();
        $isStaff = $user->canReviewDesignerApplications();
        $issue->load([
            'order.user:id,name',
            'designerOrder.items',
            'designerOrder.designerProfile:id,user_id,brand_name,pickup_address',
            'item',
            'attachments',
            'refunds',
            'alterationDesignerOrder.order:id,order_number',
            'messages' => fn ($query) => $query->when(! $isStaff, fn ($query) => $query->where('is_internal', false))->with('user:id,name,role')->oldest('id'),
        ]);

        return view('issues.show', [
            'issue' => $issue,
            'isStaff' => $isStaff,
            'isCustomer' => Gate::allows('actAsCustomer', $issue),
            'isDesigner' => Gate::allows('actAsDesigner', $issue),
            'timeline' => AuditLog::query()
                ->where('auditable_type', $issue->getMorphClass())
                ->where('auditable_id', $issue->id)
                ->oldest('id')
                ->get(['id', 'event', 'created_at']),
        ]);
    }

    private function customerDesignerOrder(Request $request, string $reference): DesignerOrder
    {
        return DesignerOrder::query()
            ->with(['order', 'items'])
            ->where('reference', $reference)
            ->whereHas('order', fn ($query) => $query->where('user_id', $request->user()?->id))
            ->firstOrFail();
    }
}
