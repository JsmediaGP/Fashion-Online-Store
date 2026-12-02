<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Enums\PaymentTransactionStatus;
use App\Enums\RefundStatus;
use App\Enums\TransferStatus;
use App\Models\DesignerOrder;
use App\Models\DesignerPayout;
use App\Models\DesignerProfile;
use App\Models\Order;
use App\Models\PaymentTransaction;
use App\Models\Refund;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ReportService
{
    /**
     * @return array{orders: int, order_value: int, collected: int, fees: int, fee_discounts: int, refunded: int, paid_out: int, waiting_payout: int}
     */
    public function summary(CarbonImmutable $from, CarbonImmutable $until): array
    {
        $paidOrders = $this->paidOrders($from, $until);

        return [
            'orders' => (clone $paidOrders)->count(),
            'order_value' => (int) (clone $paidOrders)->sum('subtotal_minor'),
            'collected' => (int) $this->payments($from, $until)->sum('amount_minor'),
            'fees' => (int) (clone $paidOrders)->sum('platform_fee_minor'),
            'fee_discounts' => (int) (clone $paidOrders)->sum('fee_discount_minor'),
            'refunded' => (int) $this->refunds($from, $until)->sum('amount_minor'),
            'paid_out' => (int) $this->payouts($from, $until)->sum('amount_minor'),
            'waiting_payout' => (int) DesignerPayout::query()->whereIn('status', [TransferStatus::PendingApproval, TransferStatus::Processing])->sum('amount_minor'),
        ];
    }

    /**
     * Sales and payouts for each designer in the period, largest sales first.
     *
     * @return Collection<int, array{brand: string, orders: int, sales: int, paid_out: int}>
     */
    public function byDesigner(CarbonImmutable $from, CarbonImmutable $until): Collection
    {
        $sales = DesignerOrder::query()
            ->whereHas('order', fn (Builder $query) => $query->whereIn('id', $this->paidOrders($from, $until)->select('id')))
            ->selectRaw('designer_profile_id, max(designer_brand_name) as brand, count(*) as orders, sum(subtotal_minor) as sales')
            ->groupBy('designer_profile_id')
            ->get()
            ->keyBy('designer_profile_id');
        $payouts = $this->payouts($from, $until)->selectRaw('designer_profile_id, sum(amount_minor) as paid_out')->groupBy('designer_profile_id')->pluck('paid_out', 'designer_profile_id');
        $brands = DesignerProfile::query()->whereIn('id', $payouts->keys())->pluck('brand_name', 'id');

        return $sales->keys()->merge($payouts->keys())->unique()->map(fn (mixed $id): array => [
            'brand' => (string) ($sales[$id]->brand ?? $brands[$id] ?? 'Unknown designer'),
            'orders' => (int) ($sales[$id]->orders ?? 0),
            'sales' => (int) ($sales[$id]->sales ?? 0),
            'paid_out' => (int) ($payouts[$id] ?? 0),
        ])->sortByDesc('sales')->values();
    }

    /** @return Builder<Order> */
    public function paidOrders(CarbonImmutable $from, CarbonImmutable $until): Builder
    {
        return Order::query()
            ->whereIn('payment_status', [PaymentStatus::Paid, PaymentStatus::Refunded])
            ->whereBetween('placed_at', [$from, $until]);
    }

    /** @return Builder<PaymentTransaction> */
    public function payments(CarbonImmutable $from, CarbonImmutable $until): Builder
    {
        return PaymentTransaction::query()->where('status', PaymentTransactionStatus::Successful)->whereBetween('paid_at', [$from, $until]);
    }

    /** @return Builder<Refund> */
    public function refunds(CarbonImmutable $from, CarbonImmutable $until): Builder
    {
        return Refund::query()->where('status', RefundStatus::Completed)->whereBetween('completed_at', [$from, $until]);
    }

    /** @return Builder<DesignerPayout> */
    public function payouts(CarbonImmutable $from, CarbonImmutable $until): Builder
    {
        return DesignerPayout::query()->where('status', TransferStatus::Paid)->whereBetween('paid_at', [$from, $until]);
    }
}
