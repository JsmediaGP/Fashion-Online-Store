<?php

namespace App\Services;

use App\Enums\CancellationRequestStatus;
use App\Enums\CustomRequestStatus;
use App\Enums\IssueStatus;
use App\Enums\OrderStatus;
use App\Models\DesignerOrder;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class AccountDeletionGuard
{
    private const FINISHED_REQUESTS = [CustomRequestStatus::Completed, CustomRequestStatus::Declined, CustomRequestStatus::Cancelled];

    /**
     * Explain why an account must be kept for now, or return null when it can be deleted.
     */
    public function reasonToKeep(User $user): ?string
    {
        if ($user->canReviewDesignerApplications()) {
            return 'Team accounts cannot be deleted here. Please ask an administrator.';
        }

        $profile = $user->designerProfile;

        if ($profile?->ledgerEntries()->exists() || $profile?->payouts()->exists()) {
            return 'Accounts with payment records cannot be deleted. Please contact Asonex.';
        }

        if ($profile !== null && ($this->hasUnfinishedOrders($profile->orders()->getQuery()) || $profile->customRequests()->whereNotIn('status', self::FINISHED_REQUESTS)->exists())) {
            return 'Finish or cancel your open customer orders and requests before deleting your account.';
        }

        $orders = DesignerOrder::query()->whereHas('order', fn (Builder $query) => $query->where('user_id', $user->id));

        if ($this->hasUnfinishedOrders($orders) || $user->customRequests()->whereNotIn('status', self::FINISHED_REQUESTS)->exists()) {
            return 'Finish or cancel your open orders and requests before deleting your account.';
        }

        return null;
    }

    /** @param Builder<DesignerOrder> $orders */
    private function hasUnfinishedOrders(Builder $orders): bool
    {
        return $orders->where(fn (Builder $query) => $query
            ->whereNotIn('status', [OrderStatus::Delivered, OrderStatus::Cancelled])
            ->orWhere('report_window_ends_at', '>', now())
            ->orWhereHas('issues', fn (Builder $query) => $query->whereNotIn('status', IssueStatus::finished()))
            ->orWhereHas('cancellationRequests', fn (Builder $query) => $query->whereIn('status', [CancellationRequestStatus::PendingReview, CancellationRequestStatus::RefundPending])))
            ->exists();
    }
}
