<?php

namespace App\Services;

use App\Contracts\TransferGateway;
use App\Enums\CancellationRequestStatus;
use App\Enums\DesignerProfileStatus;
use App\Enums\FabricSource;
use App\Enums\IssueParty;
use App\Enums\IssueStatus;
use App\Enums\LedgerEntryType;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PayoutKind;
use App\Enums\PayoutStatus;
use App\Enums\ProductionStage;
use App\Enums\TransferStatus;
use App\Exceptions\PaymentGatewayException;
use App\Models\DesignerLedgerEntry;
use App\Models\DesignerOrder;
use App\Models\DesignerPayout;
use App\Models\DesignerProfile;
use App\Models\User;
use App\Notifications\DesignerPayoutUpdated;
use App\Payments\TransferResult;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DesignerFinanceService
{
    public function __construct(
        private TransferGateway $transfers,
        private AuditLogger $audit,
        private PaymentLog $log,
    ) {}

    /**
     * Get what Asonex owes the designer and has not reserved for a payout. Negative means the designer owes Asonex.
     */
    public function balance(DesignerProfile $profile): int
    {
        return (int) $profile->ledgerEntries()->sum('amount_minor');
    }

    /** @return array{available: int, owing: int, processing: int, paid: int, held: int} */
    public function summary(DesignerProfile $profile): array
    {
        $balance = $this->balance($profile);
        $held = $profile->orders()
            ->whereNull('settled_at')
            ->whereNotIn('status', [OrderStatus::Cancelled])
            ->whereHas('order', fn ($query) => $query->where('payment_status', PaymentStatus::Paid))
            ->get()
            ->sum(fn (DesignerOrder $order): int => max(0, $order->entitlementMinor() - $this->advanceEarned($order)));

        return [
            'available' => max(0, $balance),
            'owing' => max(0, -$balance),
            'processing' => (int) $profile->payouts()->whereIn('status', [TransferStatus::PendingApproval, TransferStatus::Processing])->sum('amount_minor'),
            'paid' => (int) $profile->payouts()->where('status', TransferStatus::Paid)->sum('amount_minor'),
            'held' => (int) $held,
        ];
    }

    /**
     * Work out the upfront amount for a custom order and why it may be unavailable.
     *
     * @return array{amount: int, percent: int, reason: string|null}
     */
    public function advanceFor(DesignerOrder $designerOrder): array
    {
        $customRequest = $designerOrder->customRequest;
        $profile = $designerOrder->designerProfile;
        $unavailable = fn (string $reason): array => ['amount' => 0, 'percent' => 0, 'reason' => $reason];

        if ($customRequest === null || $profile === null) {
            return $unavailable('Upfront payment is only for custom orders.');
        }

        if (! $profile->payoutAccount?->isVerified()) {
            return $unavailable('Add your payout details and wait for them to be verified.');
        }

        if ($this->balance($profile) < 0) {
            return $unavailable('You owe Asonex from an earlier order.');
        }

        $missingPhoto = $profile->payouts()
            ->live()
            ->where('kind', PayoutKind::Advance)
            ->whereNot('designer_order_id', $designerOrder->id)
            ->whereHas('designerOrder', fn ($query) => $query
                ->whereNot('status', OrderStatus::Cancelled)
                ->whereDoesntHave('customRequest.productionUpdates', fn ($query) => $query
                    ->where('stage', ProductionStage::FabricConfirmed)
                    ->whereNotNull('image_path')))
            ->with('designerOrder:id,reference')
            ->first();

        if ($missingPhoto !== null) {
            return $unavailable("Upload a fabric photo for {$missingPhoto->designerOrder->reference} first.");
        }

        $isReduced = $customRequest->fabric_source === FabricSource::Customer || $this->trustedOrders($profile) < (int) config('marketplace.advance.trusted_after_orders');
        $percent = (int) config($isReduced ? 'marketplace.advance.reduced_percent' : 'marketplace.advance.percent');
        $amount = min(intdiv($designerOrder->subtotal_minor * $percent, 100), (int) config('marketplace.advance.maximum_minor'));

        return ['amount' => $amount, 'percent' => $percent, 'reason' => null];
    }

    /**
     * Earn the upfront part of a custom order once work starts.
     */
    public function startWork(DesignerOrder $designerOrder): void
    {
        DB::transaction(function () use ($designerOrder): void {
            $profile = $this->lockProfile($designerOrder);
            $advance = $this->advanceFor($designerOrder);

            if ($advance['amount'] <= 0) {
                $designerOrder->update(['advance_note' => $advance['reason']]);

                return;
            }

            if ($this->record($profile, "advance:{$designerOrder->id}", LedgerEntryType::AdvanceEarned, $advance['amount'], "{$advance['percent']}% upfront for {$designerOrder->reference}", $designerOrder)) {
                $designerOrder->update(['advance_note' => null]);
                $this->createPayout($profile, $designerOrder, PayoutKind::Advance, $advance['amount']);
            }
        });
    }

    /**
     * Close an order's account once: pay what is left, or record what the designer owes.
     */
    public function settle(DesignerOrder $designerOrder, int $entitlementMinor): void
    {
        DB::transaction(function () use ($designerOrder, $entitlementMinor): void {
            $profile = $this->lockProfile($designerOrder);
            $lockedOrder = DesignerOrder::query()->lockForUpdate()->findOrFail($designerOrder->id);

            if ($lockedOrder->settled_at !== null) {
                return;
            }

            $this->cancelUnsentAdvance($profile, $lockedOrder);
            $settlement = $entitlementMinor - $this->advanceEarned($lockedOrder);

            if ($settlement !== 0) {
                $this->record($profile, "settlement:{$lockedOrder->id}", LedgerEntryType::OrderSettled, $settlement, $settlement > 0
                    ? "Final amount for {$lockedOrder->reference}"
                    : "Amount to recover for {$lockedOrder->reference}", $lockedOrder);
            }

            $lockedOrder->update([
                'settled_at' => now(),
                'settlement_minor' => $settlement,
                'final_payable_minor' => min(max(0, $settlement), max(0, $this->balance($profile))),
            ]);
            $this->queueFinalPayout($profile, $lockedOrder);
        });
    }

    /**
     * Recover a refund made after an order was settled. Unsent payouts for the order are recalculated,
     * and anything already paid is taken from the designer's next earnings.
     */
    public function recoverAfterSettlement(DesignerOrder $designerOrder, int $amountMinor, string $key, string $description): void
    {
        if ($amountMinor <= 0) {
            return;
        }

        DB::transaction(function () use ($designerOrder, $amountMinor, $key, $description): void {
            $profile = $this->lockProfile($designerOrder);
            $lockedOrder = DesignerOrder::query()->lockForUpdate()->findOrFail($designerOrder->id);

            if (DesignerLedgerEntry::query()->where('entry_key', "recovery:{$key}")->exists()) {
                return;
            }

            $lockedOrder->payouts()
                ->where('kind', PayoutKind::Final)
                ->where('status', TransferStatus::PendingApproval)
                ->get()
                ->each(fn (DesignerPayout $payout) => $this->returnPayout($profile, $payout, TransferStatus::Rejected, 'Recalculated after a refund on this order.'));

            $this->record($profile, "recovery:{$key}", LedgerEntryType::RefundRecovered, -$amountMinor, $description, $lockedOrder);
            $lockedOrder->update([
                'settlement_minor' => (int) $lockedOrder->settlement_minor - $amountMinor,
                'final_payable_minor' => max(0, (int) $lockedOrder->final_payable_minor - $amountMinor),
            ]);
            $this->queueFinalPayout($profile, $lockedOrder);
        });
    }

    /**
     * Create payouts for settled orders that could not be queued earlier.
     */
    public function queueUnpaid(DesignerProfile $profile): int
    {
        return DB::transaction(function () use ($profile): int {
            $lockedProfile = DesignerProfile::query()->lockForUpdate()->findOrFail($profile->id);

            return $lockedProfile->orders()
                ->whereNotNull('settled_at')
                ->where('final_payable_minor', '>', 0)
                ->orderBy('settled_at')
                ->get()
                ->filter(fn (DesignerOrder $order): bool => $this->queueFinalPayout($lockedProfile, $order))
                ->count();
        });
    }

    public function approve(DesignerPayout $payout, User $administrator): DesignerPayout
    {
        Gate::forUser($administrator)->authorize('manage-payouts');

        [$payout, $recipientCode] = DB::transaction(function () use ($payout, $administrator): array {
            $lockedPayout = DesignerPayout::query()->lockForUpdate()->findOrFail($payout->id);
            $profile = $lockedPayout->designerProfile;
            $account = $profile->payoutAccount;

            if ($lockedPayout->status !== TransferStatus::PendingApproval) {
                throw ValidationException::withMessages(['payout' => 'This payout has already been handled.']);
            }

            if ($profile->status !== DesignerProfileStatus::Active) {
                throw ValidationException::withMessages(['payout' => 'This designer is suspended.']);
            }

            if (! $account?->isVerified() || $account->recipient_code === null) {
                throw ValidationException::withMessages(['payout' => 'The designer’s payout details are not verified.']);
            }

            if ($lockedPayout->designerOrder->issues()->open()->exists()) {
                throw ValidationException::withMessages(['payout' => 'This order has an open case.']);
            }

            if ($lockedPayout->designerOrder->cancellationRequests()->where('status', CancellationRequestStatus::PendingReview)->exists()) {
                throw ValidationException::withMessages(['payout' => 'This order has a cancellation under review.']);
            }

            $lockedPayout->update([
                'status' => TransferStatus::Processing,
                'bank_name' => $account->bank_name,
                'account_last_four' => $account->account_last_four,
                'account_name' => $account->account_name,
                'approved_by_user_id' => $administrator->id,
                'approved_at' => now(),
            ]);
            $this->audit->record($administrator, 'payout.approved', $lockedPayout, ['reference' => $lockedPayout->reference, 'amount_minor' => $lockedPayout->amount_minor]);

            return [$lockedPayout, $account->recipient_code];
        });

        try {
            return $this->applyResult($payout, $this->transfers->send($payout, $recipientCode));
        } catch (PaymentGatewayException $exception) {
            $payout->update(['note' => $exception->getMessage()]);

            return $payout;
        }
    }

    /**
     * Ask the provider about a payout whose outcome is not known yet.
     */
    public function check(DesignerPayout $payout): DesignerPayout
    {
        if ($payout->status !== TransferStatus::Processing) {
            throw ValidationException::withMessages(['payout' => 'This payout is not being sent.']);
        }

        try {
            return $this->applyResult($payout, $this->transfers->verify($payout));
        } catch (PaymentGatewayException $exception) {
            throw ValidationException::withMessages(['payout' => $exception->getMessage()]);
        }
    }

    public function reject(DesignerPayout $payout, User $administrator, string $reason): void
    {
        Gate::forUser($administrator)->authorize('manage-payouts');

        DB::transaction(function () use ($payout, $administrator, $reason): void {
            $profile = DesignerProfile::query()->lockForUpdate()->findOrFail($payout->designer_profile_id);
            $lockedPayout = DesignerPayout::query()->lockForUpdate()->findOrFail($payout->id);

            if ($lockedPayout->status !== TransferStatus::PendingApproval) {
                throw ValidationException::withMessages(['payout' => 'This payout has already been handled.']);
            }

            $this->returnPayout($profile, $lockedPayout, TransferStatus::Rejected, trim($reason));
            $this->audit->record($administrator, 'payout.rejected', $lockedPayout, ['reference' => $lockedPayout->reference, 'reason' => trim($reason)]);
        });

        $this->notify($payout->refresh(), 'A payout was not approved', "{$payout->formattedAmount()} for {$payout->designerOrder->reference}: {$reason}");
    }

    /** @param array<string, mixed> $data */
    public function handleWebhook(string $event, array $data): void
    {
        $status = match ($event) {
            'transfer.success' => TransferStatus::Paid,
            'transfer.failed' => TransferStatus::Failed,
            'transfer.reversed' => TransferStatus::Reversed,
            default => null,
        };
        $payout = $status === null ? null : DesignerPayout::query()->where('reference', (string) ($data['reference'] ?? ''))->first();

        if ($status === null || $payout === null || (int) ($data['amount'] ?? 0) !== $payout->amount_minor) {
            return;
        }

        $this->applyResult($payout, new TransferResult($status, is_string($data['transfer_code'] ?? null) ? $data['transfer_code'] : null));
    }

    public function applyResult(DesignerPayout $payout, TransferResult $result): DesignerPayout
    {
        $changed = DB::transaction(function () use ($payout, $result): bool {
            $profile = DesignerProfile::query()->lockForUpdate()->findOrFail($payout->designer_profile_id);
            $lockedPayout = DesignerPayout::query()->lockForUpdate()->findOrFail($payout->id);
            $canChange = match ($result->status) {
                TransferStatus::Paid, TransferStatus::Failed => $lockedPayout->status === TransferStatus::Processing,
                TransferStatus::Reversed => in_array($lockedPayout->status, [TransferStatus::Processing, TransferStatus::Paid], true),
                default => false,
            };

            if (! $canChange) {
                return false;
            }

            if ($result->status === TransferStatus::Paid) {
                $lockedPayout->update(['status' => TransferStatus::Paid, 'transfer_code' => $result->transferCode, 'note' => $result->message, 'paid_at' => now()]);
            } else {
                $lockedPayout->update(['transfer_code' => $result->transferCode]);
                $this->returnPayout($profile, $lockedPayout, $result->status, $result->message ?? $result->status->label());
            }

            $this->audit->record(null, "payout.{$result->status->value}", $lockedPayout, ['reference' => $lockedPayout->reference, 'amount_minor' => $lockedPayout->amount_minor]);

            return true;
        });

        $payout->refresh();
        $this->logBalance($payout);

        if ($changed) {
            $payout->status === TransferStatus::Paid
                ? $this->notify($payout, 'You have been paid', "{$payout->formattedAmount()} for {$payout->designerOrder->reference} was sent to {$payout->bank_name} ending {$payout->account_last_four}.")
                : $this->notify($payout, 'A payout could not be completed', "{$payout->formattedAmount()} for {$payout->designerOrder->reference} was returned to your balance.");
        }

        return $payout;
    }

    public function advanceEarned(DesignerOrder $designerOrder): int
    {
        return (int) DesignerLedgerEntry::query()
            ->where('designer_order_id', $designerOrder->id)
            ->whereIn('type', [LedgerEntryType::AdvanceEarned, LedgerEntryType::AdvanceCancelled])
            ->sum('amount_minor');
    }

    private function trustedOrders(DesignerProfile $profile): int
    {
        return $profile->orders()
            ->whereHas('customRequest')
            ->where('status', OrderStatus::Delivered)
            ->whereIn('payout_status', [PayoutStatus::Eligible, PayoutStatus::NotPayable])
            ->whereDoesntHave('issues', fn ($query) => $query
                ->where('status', IssueStatus::Resolved)
                ->where('responsible_party', IssueParty::Designer))
            ->count();
    }

    private function lockProfile(DesignerOrder $designerOrder): DesignerProfile
    {
        return DesignerProfile::query()->lockForUpdate()->findOrFail($designerOrder->designer_profile_id);
    }

    private function queueFinalPayout(DesignerProfile $profile, DesignerOrder $designerOrder): bool
    {
        if (! $profile->payoutAccount()->first()?->isVerified()) {
            return false;
        }

        $queued = (int) $designerOrder->payouts()->live()->where('kind', PayoutKind::Final)->sum('amount_minor');
        $amount = min((int) $designerOrder->final_payable_minor - $queued, $this->balance($profile));

        if ($amount <= 0) {
            return false;
        }

        $this->createPayout($profile, $designerOrder, PayoutKind::Final, $amount);

        return true;
    }

    private function createPayout(DesignerProfile $profile, DesignerOrder $designerOrder, PayoutKind $kind, int $amount): void
    {
        $payout = $profile->payouts()->create([
            'reference' => 'asx-pay-'.Str::lower(Str::random(20)),
            'designer_order_id' => $designerOrder->id,
            'kind' => $kind,
            'status' => TransferStatus::PendingApproval,
            'amount_minor' => $amount,
        ]);
        $this->record($profile, "payout:{$payout->id}", LedgerEntryType::PayoutReserved, -$amount, "{$kind->label()} payout for {$designerOrder->reference}", $designerOrder, $payout);
    }

    private function cancelUnsentAdvance(DesignerProfile $profile, DesignerOrder $designerOrder): void
    {
        $designerOrder->payouts()
            ->where('kind', PayoutKind::Advance)
            ->where('status', TransferStatus::PendingApproval)
            ->get()
            ->each(fn (DesignerPayout $payout) => $this->returnPayout($profile, $payout, TransferStatus::Rejected, 'The order closed before this was sent.'));
    }

    /**
     * Put a payout that did not go out back on the balance. An upfront payment is no longer owed until settlement.
     */
    private function returnPayout(DesignerProfile $profile, DesignerPayout $payout, TransferStatus $status, string $note): void
    {
        $payout->update(['status' => $status, 'note' => $note]);
        $order = $payout->designerOrder;
        $this->record($profile, "payout-returned:{$payout->id}", LedgerEntryType::PayoutReturned, $payout->amount_minor, "{$payout->kind->label()} payout returned for {$order->reference}", $order, $payout);

        if ($payout->kind === PayoutKind::Advance) {
            $this->record($profile, "advance-cancelled:{$payout->id}", LedgerEntryType::AdvanceCancelled, -$payout->amount_minor, "Upfront payment not sent for {$order->reference}", $order, $payout);
            $order->update(['advance_note' => $note]);
        }
    }

    private function record(DesignerProfile $profile, string $key, LedgerEntryType $type, int $amount, string $description, ?DesignerOrder $designerOrder = null, ?DesignerPayout $payout = null): bool
    {
        if (DesignerLedgerEntry::query()->where('entry_key', $key)->exists()) {
            return false;
        }

        $profile->ledgerEntries()->create([
            'designer_order_id' => $designerOrder?->id,
            'designer_payout_id' => $payout?->id,
            'entry_key' => $key,
            'type' => $type,
            'amount_minor' => $amount,
            'balance_after_minor' => $this->balance($profile) + $amount,
            'description' => $description,
        ]);

        return true;
    }

    private function logBalance(DesignerPayout $payout): void
    {
        $order = $payout->designerOrder->load('payouts');
        $profile = $payout->designerProfile;

        $this->log->write('designer.balance', [
            'designer' => $profile->brand_name,
            'payout' => $payout->reference,
            'payout_status' => $payout->status->value,
            'order' => $order->reference,
            'order_value' => $this->log->naira($order->total_minor),
            'sent_to_designer' => $this->log->naira($order->sentMinor()),
            'being_processed' => $this->log->naira($order->beingSentMinor()),
            'remaining_on_order' => $this->log->naira($order->remainingMinor()),
            'account_balance' => $this->log->naira($this->balance($profile)),
        ]);
    }

    private function notify(DesignerPayout $payout, string $heading, string $body): void
    {
        $payout->designerProfile->user?->notify(new DesignerPayoutUpdated($heading, $body));
    }
}
