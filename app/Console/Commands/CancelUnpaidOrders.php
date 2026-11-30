<?php

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentTransactionStatus;
use App\Exceptions\PaymentGatewayException;
use App\Models\Order;
use App\Notifications\OrderPaymentReminder;
use App\Services\OrderCancellationService;
use App\Services\PaymentService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Throwable;

#[Signature('orders:cancel-unpaid')]
#[Description('Remind customers about unpaid ready-to-wear orders, then cancel expired ones and return their stock')]
class CancelUnpaidOrders extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(OrderCancellationService $cancellations, PaymentService $payments): int
    {
        $reminded = $this->sendPaymentReminders($payments);
        $cancelled = 0;
        $skipped = 0;

        $this->expiredOrders()->chunkById(100, function ($orders) use ($cancellations, $payments, &$cancelled, &$skipped): void {
            foreach ($orders as $order) {
                if (! $this->reconcilePayments($order, $payments)) {
                    $skipped++;

                    continue;
                }

                if ($cancellations->cancelExpired($order)) {
                    $cancelled++;
                }
            }
        });

        $this->components->info("Sent {$reminded} payment reminders. Cancelled {$cancelled} unpaid orders. Skipped {$skipped} orders that could not be checked with the payment provider.");

        return self::SUCCESS;
    }

    /** @return Builder<Order> */
    private function expiredOrders(): Builder
    {
        $paymentCutoff = now()->subHours((int) config('marketplace.unpaid_order_hours'));
        $quoteCutoff = now()->subHours((int) config('marketplace.delivery_quote_hours'));

        $reminderCutoff = now()->subHours($this->reminderHours());

        return $this->unpaidOrders()
            ->where(fn (Builder $query) => $query
                ->where(fn (Builder $query) => $this
                    ->inactiveSince($query, OrderStatus::AwaitingPayment, $paymentCutoff)
                    ->where('payment_reminder_sent_at', '<=', $reminderCutoff))
                ->orWhere(fn (Builder $query) => $this->inactiveSince($query, OrderStatus::AwaitingDeliveryQuote, $quoteCutoff)));
    }

    /** @return Builder<Order> */
    private function unpaidOrders(): Builder
    {
        return Order::query()
            ->whereIn('payment_status', [PaymentStatus::Pending, PaymentStatus::Failed])
            ->whereHas('designerOrders.items', fn (Builder $query) => $query->whereNotNull('product_variant_id'));
    }

    private function reminderHours(): int
    {
        return (int) config('marketplace.payment_reminder_hours');
    }

    private function sendPaymentReminders(PaymentService $payments): int
    {
        $sent = 0;
        $cutoff = now()->subHours(max(0, (int) config('marketplace.unpaid_order_hours') - $this->reminderHours()));

        $this->inactiveSince($this->unpaidOrders(), OrderStatus::AwaitingPayment, $cutoff)
            ->whereNull('payment_reminder_sent_at')
            ->with('user')
            ->chunkById(100, function ($orders) use ($payments, &$sent): void {
                foreach ($orders as $order) {
                    if (! $this->reconcilePayments($order, $payments) || $order->refresh()->payment_status === PaymentStatus::Paid) {
                        continue;
                    }

                    $order->update(['payment_reminder_sent_at' => now()]);

                    try {
                        $order->user?->notify(new OrderPaymentReminder($order->order_number, $order->formattedTotal(), $this->reminderHours()));
                        $sent++;
                    } catch (Throwable $exception) {
                        report($exception);
                    }
                }
            });

        return $sent;
    }

    /**
     * @param  Builder<Order>  $query
     * @return Builder<Order>
     */
    private function inactiveSince(Builder $query, OrderStatus $status, CarbonImmutable $cutoff): Builder
    {
        return $query->where('status', $status)
            ->where('placed_at', '<=', $cutoff)
            ->whereDoesntHave('designerOrders.deliveryQuote', fn (Builder $query) => $query
                ->where(fn (Builder $query) => $query
                    ->where('quoted_at', '>', $cutoff)
                    ->orWhere('accepted_at', '>', $cutoff)));
    }

    /**
     * Confirm with the provider that no started payment has succeeded before giving up on the order.
     */
    private function reconcilePayments(Order $order, PaymentService $payments): bool
    {
        $startedPayments = $order->paymentTransactions()
            ->where('status', PaymentTransactionStatus::Initialized)
            ->get();

        try {
            foreach ($startedPayments as $payment) {
                $payments->verify($payment);
            }
        } catch (PaymentGatewayException $exception) {
            report($exception);

            return false;
        }

        return true;
    }
}
