<?php

namespace App\Http\Controllers;

use App\Enums\CustomRequestStatus;
use App\Enums\FulfilmentMethod;
use App\Models\CustomRequest;
use App\Models\CustomRequestMessage;
use App\Models\DesignerProfile;
use App\Models\User;
use App\Notifications\CustomRequestUpdated;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DesignerCustomRequestController extends Controller
{
    public function index(Request $request): View
    {
        $profile = $this->profile($request);
        $queues = $this->queues();
        $validated = $request->validate([
            'queue' => ['nullable', 'string', Rule::in(array_keys($queues))],
            'q' => ['nullable', 'string', 'max:80'],
            'fulfilment' => ['nullable', Rule::enum(FulfilmentMethod::class)],
            'sort' => ['nullable', 'string', Rule::in(['newest', 'oldest', 'needed_soon'])],
        ]);

        $activeQueue = $validated['queue'] ?? 'all';
        $search = trim($validated['q'] ?? '');
        $fulfilment = $validated['fulfilment'] ?? null;
        $sort = $validated['sort'] ?? 'newest';

        $statusCounts = $profile->customRequests()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        foreach ($queues as $key => $queue) {
            $queues[$key]['count'] = $queue['statuses'] === []
                ? $statusCounts->sum()
                : collect($queue['statuses'])->sum(
                    fn (CustomRequestStatus $status): int => (int) $statusCounts->get($status->value, 0)
                );
        }

        $summaryCounts = [
            'new' => (int) $statusCounts->get(CustomRequestStatus::Submitted->value, 0),
            'quote_work' => collect([
                CustomRequestStatus::Reviewing,
                CustomRequestStatus::ChangesRequested,
            ])->sum(fn (CustomRequestStatus $status): int => (int) $statusCounts->get($status->value, 0)),
            'awaiting_customer' => collect([
                CustomRequestStatus::QuoteSent,
                CustomRequestStatus::AwaitingPayment,
            ])->sum(fn (CustomRequestStatus $status): int => (int) $statusCounts->get($status->value, 0)),
            'active_work' => collect([
                CustomRequestStatus::Confirmed,
                CustomRequestStatus::InProduction,
                CustomRequestStatus::Fitting,
            ])->sum(fn (CustomRequestStatus $status): int => (int) $statusCounts->get($status->value, 0)),
        ];

        $customRequestsQuery = $profile->customRequests()
            ->with('user:id,name,email')
            ->withCount(['messages as unread_messages_count' => fn ($query) => $query
                ->whereNull('read_at')
                ->where('user_id', '!=', $request->user()->id)]);

        if ($queues[$activeQueue]['statuses'] !== []) {
            $customRequestsQuery->whereIn('status', $queues[$activeQueue]['statuses']);
        }

        if ($search !== '') {
            $customRequestsQuery->where(function ($query) use ($search): void {
                $query->where('reference', 'like', "%{$search}%")
                    ->orWhere('outfit_type', 'like', "%{$search}%")
                    ->orWhere('occasion', 'like', "%{$search}%")
                    ->orWhere('contact_name', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search): void {
                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        if ($fulfilment !== null) {
            $customRequestsQuery->where('fulfilment_method', $fulfilment);
        }

        match ($sort) {
            'oldest' => $customRequestsQuery->orderBy('created_at')->orderBy('id'),
            'needed_soon' => $customRequestsQuery
                ->orderByRaw('desired_date IS NULL')
                ->orderBy('desired_date')
                ->orderByDesc('id'),
            default => $customRequestsQuery->orderByDesc('created_at')->orderByDesc('id'),
        };

        $customRequests = $customRequestsQuery->paginate(15)->withQueryString();
        $unreadMessagesCount = CustomRequestMessage::query()
            ->whereNull('read_at')
            ->where('user_id', '!=', $request->user()->id)
            ->whereHas('customRequest', fn ($query) => $query->whereBelongsTo($profile, 'designerProfile'))
            ->count();

        return view('designer.custom-requests.index', [
            'customRequests' => $customRequests,
            'queues' => $queues,
            'summaryCounts' => $summaryCounts,
            'activeQueue' => $activeQueue,
            'filters' => [
                'q' => $search,
                'fulfilment' => $fulfilment,
                'sort' => $sort,
            ],
            'fulfilmentMethods' => FulfilmentMethod::cases(),
            'unreadMessagesCount' => $unreadMessagesCount,
        ]);
    }

    public function show(Request $request, CustomRequest $customRequest): View
    {
        $profile = $this->profile($request);
        abort_unless($customRequest->designer_profile_id === $profile->id, 404);
        $customRequest->messages()
            ->whereNull('read_at')
            ->where('user_id', '!=', $request->user()->id)
            ->update(['read_at' => now()]);
        $customRequest->load(['user', 'attachments', 'messages.user', 'quotes', 'productionUpdates.user', 'fittingAppointments', 'designerOrder.order', 'designerOrder.deliveryQuote']);

        return view('designer.custom-requests.show', compact('customRequest'));
    }

    public function update(Request $request, CustomRequest $customRequest): RedirectResponse
    {
        $profile = $this->profile($request);
        abort_unless($customRequest->designer_profile_id === $profile->id, 404);
        $data = $request->validate(['decision' => ['required', 'in:review,decline'], 'reason' => ['nullable', 'required_if:decision,decline', 'string', 'max:1000']]);
        $status = $data['decision'] === 'review' ? CustomRequestStatus::Reviewing : CustomRequestStatus::Declined;
        $customRequest->update(['status' => $status, 'declined_at' => $status === CustomRequestStatus::Declined ? now() : null]);
        if ($status === CustomRequestStatus::Declined) {
            $customRequest->messages()->create(['user_id' => $request->user()->id, 'body' => $data['reason']]);
        }
        $customRequest->user->notify(new CustomRequestUpdated('Custom request updated', "{$profile->brand_name} updated {$customRequest->reference} to {$status->label()}.", route('account.custom-requests.show', $customRequest)));

        return back()->with('status', 'Request updated.');
    }

    private function profile(Request $request): DesignerProfile
    {
        /** @var User $user */
        $user = $request->user();

        return $user->designerProfile()->firstOrFail();
    }

    /**
     * @return array<string, array{label: string, statuses: list<CustomRequestStatus>}>
     */
    private function queues(): array
    {
        return [
            'all' => ['label' => 'All requests', 'statuses' => []],
            'new' => ['label' => 'New', 'statuses' => [CustomRequestStatus::Submitted]],
            'quote_work' => ['label' => 'Quote work', 'statuses' => [CustomRequestStatus::Reviewing, CustomRequestStatus::ChangesRequested]],
            'awaiting_customer' => ['label' => 'Awaiting customer', 'statuses' => [CustomRequestStatus::QuoteSent, CustomRequestStatus::AwaitingPayment]],
            'delivery_setup' => ['label' => 'Delivery setup', 'statuses' => [CustomRequestStatus::AwaitingDeliveryQuote]],
            'active_work' => ['label' => 'Active work', 'statuses' => [CustomRequestStatus::Confirmed, CustomRequestStatus::InProduction, CustomRequestStatus::Fitting]],
            'production' => ['label' => 'Production', 'statuses' => [CustomRequestStatus::Confirmed, CustomRequestStatus::InProduction]],
            'fittings' => ['label' => 'Fittings', 'statuses' => [CustomRequestStatus::Fitting]],
            'ready' => ['label' => 'Ready', 'statuses' => [CustomRequestStatus::Ready]],
            'closed' => ['label' => 'Closed', 'statuses' => [CustomRequestStatus::Completed, CustomRequestStatus::Declined, CustomRequestStatus::Cancelled]],
        ];
    }
}
