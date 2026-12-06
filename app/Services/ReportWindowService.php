<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PayoutStatus;
use App\Models\DesignerOrder;
use App\Notifications\ReportWindowClosing;
use Illuminate\Support\Facades\DB;

class ReportWindowService
{
    public function __construct(private DesignerFinanceService $finance) {}

    /**
     * Start the report period and hold the designer payout.
     */
    public function start(DesignerOrder $designerOrder): void
    {
        $hours = (int) config($designerOrder->isCustomWork() ? 'marketplace.report_hours.custom' : 'marketplace.report_hours.ready_to_wear');

        $designerOrder->update([
            'report_window_ends_at' => ($designerOrder->delivered_at ?? now())->addHours($hours),
            'payout_status' => PayoutStatus::Holding,
        ]);
    }

    public function startMissing(): void
    {
        DesignerOrder::query()
            ->where('status', OrderStatus::Delivered)
            ->whereNull('payout_status')
            ->chunkById(100, fn ($orders) => $orders->each(fn (DesignerOrder $designerOrder) => $this->start($designerOrder)));
    }

    /**
     * Settle finished orders that have not been closed in the designer's account.
     */
    public function settleFinished(): void
    {
        DesignerOrder::query()
            ->where('status', OrderStatus::Delivered)
            ->whereIn('payout_status', [PayoutStatus::Eligible, PayoutStatus::NotPayable])
            ->whereNull('settled_at')
            ->where('report_window_ends_at', '<=', now())
            ->chunkById(100, fn ($orders) => $orders->each(fn (DesignerOrder $designerOrder) => $this->refreshPayout($designerOrder)));
    }

    public function sendReminders(): int
    {
        $sent = 0;

        DesignerOrder::query()
            ->with('order.user')
            ->where('payout_status', PayoutStatus::Holding)
            ->whereNull('report_reminder_sent_at')
            ->whereBetween('report_window_ends_at', [now(), now()->addHours((int) config('marketplace.report_reminder_hours'))])
            ->chunkById(100, function ($orders) use (&$sent): void {
                foreach ($orders as $designerOrder) {
                    $designerOrder->update(['report_reminder_sent_at' => now()]);
                    $designerOrder->order->user?->notify(new ReportWindowClosing($designerOrder->order->order_number, $designerOrder->reference));
                    $sent++;
                }
            });

        return $sent;
    }

    public function closeExpired(): int
    {
        $closed = 0;

        DesignerOrder::query()
            ->where('payout_status', PayoutStatus::Holding)
            ->where('report_window_ends_at', '<=', now())
            ->chunkById(100, function ($orders) use (&$closed): void {
                foreach ($orders as $designerOrder) {
                    DB::transaction(function () use ($designerOrder): void {
                        $this->refreshPayout(DesignerOrder::query()->lockForUpdate()->findOrFail($designerOrder->id));
                    });
                    $closed++;
                }
            });

        return $closed;
    }

    /**
     * Recalculate the payout state from the report period and any open case.
     */
    public function refreshPayout(DesignerOrder $designerOrder): void
    {
        $status = match (true) {
            $designerOrder->issues()->open()->exists() => PayoutStatus::OnHold,
            $designerOrder->payoutAmountMinor() === 0 => PayoutStatus::NotPayable,
            $designerOrder->report_window_ends_at?->isFuture() => PayoutStatus::Holding,
            default => PayoutStatus::Eligible,
        };

        $designerOrder->update([
            'payout_status' => $status,
            'payout_eligible_at' => $status === PayoutStatus::Eligible ? ($designerOrder->payout_eligible_at ?? now()) : null,
        ]);

        $isClosed = in_array($status, [PayoutStatus::Eligible, PayoutStatus::NotPayable], true);

        if ($isClosed && ! $designerOrder->report_window_ends_at?->isFuture() && $designerOrder->designer_profile_id !== null) {
            $this->finance->settle($designerOrder, $designerOrder->entitlementMinor());
        }
    }
}
