<?php

namespace App\Http\Controllers;

use App\Models\DesignerPayout;
use App\Models\Order;
use App\Models\PaymentTransaction;
use App\Models\Refund;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\ReportService;
use App\Support\CsvExport;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminReportController extends Controller
{
    public function index(Request $request, ReportService $reports): View
    {
        [$from, $until] = $this->period($request);

        return view('admin.reports.index', [
            'from' => $from,
            'until' => $until,
            'summary' => $reports->summary($from, $until),
            'designers' => $reports->byDesigner($from, $until),
        ]);
    }

    public function export(Request $request, string $report, ReportService $reports, AuditLogger $audit): StreamedResponse
    {
        [$from, $until] = $this->period($request);
        /** @var User $user */
        $user = $request->user();
        $audit->record($user, 'report.exported', $user, ['report' => $report, 'from' => $from->toDateString(), 'until' => $until->toDateString()]);
        $filename = "asonex-{$report}-{$from->toDateString()}-to-{$until->toDateString()}.csv";

        return match ($report) {
            'orders' => CsvExport::download($filename, ['Order', 'Placed', 'Status', 'Payment', 'Customer', 'Items (NGN)', 'Delivery (NGN)', 'Platform fee (NGN)', 'Fee discount (NGN)', 'Total (NGN)'], $reports->paidOrders($from, $until)->lazyById(500)->map(fn (Order $order): array => [
                $order->order_number, $order->placed_at->toDateTimeString(), $order->status->label(), $order->payment_status->label(), $order->contact_name,
                CsvExport::naira($order->subtotal_minor), CsvExport::naira($order->delivery_fee_minor), CsvExport::naira($order->platform_fee_minor), CsvExport::naira($order->fee_discount_minor), CsvExport::naira($order->total_minor),
            ])),
            'payments' => CsvExport::download($filename, ['Reference', 'Order', 'Paid', 'Payer email', 'Amount (NGN)'], $reports->payments($from, $until)->with('order:id,order_number')->lazyById(500)->map(fn (PaymentTransaction $payment): array => [
                $payment->reference, $payment->order->order_number, (string) $payment->paid_at, $payment->payer_email, CsvExport::naira($payment->amount_minor),
            ])),
            'refunds' => CsvExport::download($filename, ['Reference', 'Order', 'Completed', 'Amount (NGN)', 'Paid by bank transfer (NGN)', 'Provider reference'], $reports->refunds($from, $until)->with('order:id,order_number')->lazyById(500)->map(fn (Refund $refund): array => [
                $refund->reference, $refund->order->order_number, (string) $refund->completed_at, CsvExport::naira($refund->amount_minor), CsvExport::naira($refund->bank_transfer_minor), $refund->provider_reference,
            ])),
            'payouts' => CsvExport::download($filename, ['Reference', 'Designer', 'Order', 'Kind', 'Paid', 'Bank', 'Account ending', 'Amount (NGN)'], $reports->payouts($from, $until)->with(['designerProfile:id,brand_name', 'designerOrder:id,reference'])->lazyById(500)->map(fn (DesignerPayout $payout): array => [
                $payout->reference, $payout->designerProfile->brand_name, $payout->designerOrder->reference, $payout->kind->label(), (string) $payout->paid_at, $payout->bank_name, $payout->account_last_four, CsvExport::naira($payout->amount_minor),
            ])),
            default => abort(404),
        };
    }

    /** @return array{CarbonImmutable, CarbonImmutable} */
    private function period(Request $request): array
    {
        $date = fn (string $key): ?CarbonImmutable => is_string($value = $request->query($key)) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1
            ? rescue(fn () => CarbonImmutable::createFromFormat('!Y-m-d', $value), null, false)
            : null;
        $from = $date('from') ?? today()->startOfMonth()->toImmutable();
        $until = $date('until') ?? today()->toImmutable();

        if ($until->lessThan($from)) {
            [$from, $until] = [$until, $from];
        }

        return [$from->startOfDay(), $until->endOfDay()];
    }
}
