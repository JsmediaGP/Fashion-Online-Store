<?php

namespace App\Http\Controllers;

use App\Enums\CancellationRequestStatus;
use App\Enums\DesignerApplicationStatus;
use App\Enums\IssueStatus;
use App\Enums\PayoutAccountStatus;
use App\Enums\TransferStatus;
use App\Enums\UserRole;
use App\Models\DesignerApplication;
use App\Models\DesignerPayout;
use App\Models\DesignerPayoutAccount;
use App\Models\OrderCancellationRequest;
use App\Models\OrderIssue;
use App\Models\SupportMessage;
use App\Models\User;
use App\Services\AuthenticationRedirector;
use App\Services\CustomOrderMonitor;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, AuthenticationRedirector $redirector, CustomOrderMonitor $customOrders): View|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->role === UserRole::Designer) {
            return to_route('designer.studio');
        }

        if ($redirector->usesMarketplace($user)) {
            return to_route('home');
        }

        return view('dashboard', [
            'waiting' => $user->canReviewDesignerApplications() ? $this->waitingCounts($user, $customOrders) : [],
        ]);
    }

    /**
     * Count the work waiting for the Asonex team in each queue.
     *
     * @return array<string, int>
     */
    private function waitingCounts(User $user, CustomOrderMonitor $customOrders): array
    {
        return [
            'admin.designer-applications.index' => DesignerApplication::query()->where('status', DesignerApplicationStatus::UnderReview)->count(),
            'admin.support-messages.index' => SupportMessage::query()->whereNull('closed_at')->count(),
            'admin.custom-orders.index' => $customOrders->needingAttention()->count(),
            'issues.index' => OrderIssue::query()->whereIn('status', [IssueStatus::UnderReview, IssueStatus::RefundPending])->count(),
            'admin.cancellation-requests.index' => OrderCancellationRequest::query()->whereIn('status', [CancellationRequestStatus::PendingReview, CancellationRequestStatus::RefundPending])->count(),
            'admin.payouts.index' => $user->can('manage-payouts')
                ? DesignerPayout::query()->where('status', TransferStatus::PendingApproval)->count()
                    + DesignerPayoutAccount::query()->where('status', PayoutAccountStatus::Pending)->count()
                : 0,
        ];
    }
}
