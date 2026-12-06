<?php

namespace App\Services;

use App\Enums\DeliveryQuoteStatus;
use App\Enums\FulfilmentMethod;
use App\Enums\IssueParty;
use App\Enums\IssueReason;
use App\Enums\IssueRemedy;
use App\Enums\IssueStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\RefundStatus;
use App\Enums\UserRole;
use App\Models\DesignerOrder;
use App\Models\Order;
use App\Models\OrderIssue;
use App\Models\ProductVariant;
use App\Models\User;
use App\Notifications\DeliveryPricingNeeded;
use App\Notifications\OrderIssueUpdated;
use App\Notifications\OrderPlaced;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class OrderIssueService
{
    public function __construct(
        private ReportWindowService $reportWindows,
        private AuditLogger $audit,
        private PlatformFee $platformFee,
        private DesignerFinanceService $finance,
    ) {}

    /**
     * @param  array{reason: string, remedy: string, description: string, order_item_id?: int|string|null}  $data
     * @param  list<UploadedFile>  $photos
     */
    public function open(DesignerOrder $designerOrder, User $customer, array $data, array $photos): OrderIssue
    {
        $reason = IssueReason::from($data['reason']);
        $remedy = IssueRemedy::from($data['remedy']);

        $issue = $this->storingFiles(fn (Closure $store): OrderIssue => DB::transaction(function () use ($designerOrder, $customer, $data, $photos, $reason, $remedy, $store): OrderIssue {
            $lockedOrder = DesignerOrder::query()->with('order')->lockForUpdate()->findOrFail($designerOrder->id);

            abort_unless($lockedOrder->order->user_id === $customer->id, 404);

            if (! $lockedOrder->canReportIssue()) {
                throw ValidationException::withMessages(['reason' => 'A problem can no longer be reported for this order.']);
            }

            $isLateReport = ! $lockedOrder->reportWindowIsOpen();

            if ($isLateReport && ! $reason->canBeReportedLate()) {
                throw ValidationException::withMessages(['reason' => 'The time to report this kind of problem has ended. Only a faulty or badly made item can still be reported, until '.$lockedOrder->hiddenFaultDeadline()?->format('D, j M, g:i A').'.']);
            }

            if (! in_array($remedy, $reason->remedies($lockedOrder->isCustomWork()), true)) {
                throw ValidationException::withMessages(['remedy' => 'That solution is not available for this kind of problem.']);
            }

            $itemId = filled($data['order_item_id'] ?? null) ? (int) $data['order_item_id'] : null;

            if ($itemId !== null && ! $lockedOrder->items()->whereKey($itemId)->exists()) {
                throw ValidationException::withMessages(['order_item_id' => 'Choose an item from this order.']);
            }

            $alreadyRefunded = $lockedOrder->issues()
                ->whereNotNull('refunded_at')
                ->where('remedy', IssueRemedy::Refund)
                ->when($itemId !== null, fn ($query) => $query->where(fn ($query) => $query->whereNull('order_item_id')->orWhere('order_item_id', $itemId)))
                ->exists();

            if ($alreadyRefunded) {
                throw ValidationException::withMessages(['order_item_id' => 'A refund has already been completed for this item.']);
            }

            $issue = OrderIssue::query()->create([
                'reference' => $this->uniqueReference(),
                'order_id' => $lockedOrder->order_id,
                'designer_order_id' => $lockedOrder->id,
                'order_item_id' => $itemId,
                'opened_by_user_id' => $customer->id,
                'reason' => $reason,
                'remedy' => $remedy,
                'responsible_party' => $reason->responsibleParty(),
                'reported_after_window' => $isLateReport,
                'status' => IssueStatus::AwaitingDesigner,
                'description' => trim($data['description']),
                'due_at' => $this->dueAt(IssueStatus::AwaitingDesigner),
            ]);
            $issue->update(['refund_amount_minor' => $remedy === IssueRemedy::Refund ? $this->defaultRefund($issue) : null]);
            $issue->update(['platform_fee_refund_minor' => $this->feeRefund($issue)]);

            foreach ($photos as $photo) {
                $store($issue, $photo, $customer, 'evidence');
            }

            $this->reportWindows->refreshPayout($lockedOrder);
            $this->audit->record($customer, 'order_issue.opened', $issue, ['reason' => $reason->value, 'remedy' => $remedy->value, 'reported_after_window' => $isLateReport]);

            return $issue;
        }));

        $this->notifyDesigner($issue, 'A customer reported a problem', "{$issue->reason->label()} was reported on {$designerOrder->reference}. Respond within ".$this->deadlineDays(IssueStatus::AwaitingDesigner).' days.');

        if ($issue->reported_after_window) {
            $this->notifyStaff($issue);
        }

        return $issue;
    }

    public function respond(OrderIssue $issue, User $designer, bool $accepts, string $note, ?int $feeMinor = null): OrderIssue
    {
        $issue = $this->transition($issue, [IssueStatus::AwaitingDesigner], function (OrderIssue $issue) use ($designer, $accepts, $note, $feeMinor): void {
            $issue->designer_response = trim($note);

            if (! $accepts) {
                $this->moveTo($issue, IssueStatus::UnderReview);
            } else {
                $this->applyRemedy($issue, requiresReturn: true, feeMinor: $feeMinor);
            }

            $this->audit->record($designer, $accepts ? 'order_issue.accepted' : 'order_issue.disputed', $issue);
        });

        if ($accepts) {
            $this->notifyCustomer($issue, 'The designer accepted your report', $this->nextStep($issue));
        } else {
            $this->notifyCustomer($issue, 'Asonex is reviewing your case', 'The designer disagreed with the report, so our team will decide.');
            $this->notifyStaff($issue);
        }

        return $issue;
    }

    public function acceptFee(OrderIssue $issue, User $customer): Order
    {
        $order = null;

        $issue = $this->transition($issue, [IssueStatus::AwaitingFeeAcceptance], function (OrderIssue $issue) use ($customer, &$order): void {
            $order = $this->createAlterationOrder($issue, $customer);
            $issue->alteration_designer_order_id = $order->designerOrders()->firstOrFail()->id;
            $this->finish($issue, IssueStatus::Resolved);
            $this->audit->record($customer, 'order_issue.alteration_ordered', $issue, ['order' => $order->order_number]);
        });

        /** @var Order $order */
        $customer->notify(new OrderPlaced($order->order_number, $order->formattedTotal(), $order->status === OrderStatus::AwaitingDeliveryQuote));
        $alteration = $order->designerOrders()->with('designerProfile.user')->firstOrFail();
        $this->notifyDesigner($issue, 'The customer accepted your alteration price', "Alteration order {$alteration->reference} was created.");

        if ($order->status === OrderStatus::AwaitingDeliveryQuote) {
            $alteration->designerProfile?->user?->notify(new DeliveryPricingNeeded($alteration->reference));
        }

        return $order;
    }

    /** @param array{provider: string, tracking: string, cost_minor: int} $data */
    public function sendReturn(OrderIssue $issue, User $customer, array $data, ?UploadedFile $receipt): OrderIssue
    {
        if ($issue->responsible_party === IssueParty::Designer && $data['cost_minor'] > 0 && $receipt === null) {
            throw ValidationException::withMessages(['receipt' => 'Upload the delivery receipt so the cost can be repaid.']);
        }

        $issue = $this->storingFiles(fn (Closure $store): OrderIssue => $this->transition($issue, [IssueStatus::AwaitingReturn], function (OrderIssue $issue) use ($customer, $data, $receipt, $store): void {
            $issue->return_provider = trim($data['provider']);
            $issue->return_tracking = trim($data['tracking']);
            $issue->return_cost_minor += $data['cost_minor'];
            $this->moveTo($issue, IssueStatus::ReturnInTransit);

            if ($receipt !== null) {
                $store($issue, $receipt, $customer, 'return_receipt');
            }

            $this->audit->record($customer, 'order_issue.return_sent', $issue, ['tracking' => $issue->return_tracking, 'return_cost_minor' => $issue->return_cost_minor]);
        }));

        $this->notifyDesigner($issue, 'A return is on its way to you', "{$issue->return_provider} · {$issue->return_tracking}. Confirm when it arrives.");

        return $issue;
    }

    public function receiveReturn(OrderIssue $issue, User $designer, bool $acceptable, string $note, bool $restock = false): OrderIssue
    {
        $issue = $this->transition($issue, [IssueStatus::ReturnInTransit], function (OrderIssue $issue) use ($designer, $acceptable, $note, $restock): void {
            if (! $acceptable) {
                $issue->designer_response = trim($note);
                $this->moveTo($issue, IssueStatus::UnderReview);
            } elseif ($issue->remedy === IssueRemedy::Alteration) {
                $this->moveTo($issue, IssueStatus::InAlteration);
            } else {
                $this->moveTo($issue, IssueStatus::RefundPending);

                if ($restock) {
                    $this->returnStock($issue);
                }
            }

            $this->audit->record($designer, $acceptable ? 'order_issue.return_received' : 'order_issue.return_contested', $issue, ['note' => trim($note)]);
        });

        if (! $acceptable) {
            $this->notifyCustomer($issue, 'Asonex is reviewing your return', 'The designer reported a problem with the returned item, so our team will decide.');
            $this->notifyStaff($issue);
        } else {
            $this->notifyCustomer($issue, 'Your return was received', $this->nextStep($issue));

            if ($issue->status === IssueStatus::RefundPending) {
                $this->notifyStaff($issue);
            }
        }

        return $issue;
    }

    public function sendAlteredItem(OrderIssue $issue, User $designer, string $note): OrderIssue
    {
        $issue = $this->transition($issue, [IssueStatus::InAlteration], function (OrderIssue $issue) use ($designer, $note): void {
            $issue->return_provider = null;
            $issue->return_tracking = null;
            $this->moveTo($issue, IssueStatus::AlterationReturned);
            $issue->messages()->create(['user_id' => $designer->id, 'body' => trim($note)]);
            $this->audit->record($designer, 'order_issue.alteration_sent', $issue);
        });

        $this->notifyCustomer($issue, 'Your altered item is on its way', 'Try it on and tell us whether it is fixed within '.$this->deadlineDays(IssueStatus::AlterationReturned).' days of receiving this notice.');

        return $issue;
    }

    public function confirmAlteration(OrderIssue $issue, User $customer, bool $fixed, string $note): OrderIssue
    {
        $issue = $this->transition($issue, [IssueStatus::AlterationReturned], function (OrderIssue $issue) use ($customer, $fixed, $note): void {
            if ($fixed) {
                $this->closeAlteration($issue);
            } else {
                $issue->messages()->create(['user_id' => $customer->id, 'body' => trim($note)]);
                $this->moveTo($issue, IssueStatus::UnderReview);
            }

            $this->audit->record($customer, $fixed ? 'order_issue.alteration_confirmed' : 'order_issue.alteration_rejected', $issue);
        });

        $this->notifyDesigner($issue, $fixed ? 'The customer is happy with the alteration' : 'The alteration did not solve the problem', $fixed ? 'The case is complete.' : 'Our team will decide the next step.');

        if ($issue->status->isOpen()) {
            $this->notifyStaff($issue);
        }

        return $issue;
    }

    public function withdraw(OrderIssue $issue, User $customer): OrderIssue
    {
        $issue = $this->transition($issue, [IssueStatus::AwaitingDesigner, IssueStatus::UnderReview, IssueStatus::AwaitingReturn, IssueStatus::AwaitingFeeAcceptance], function (OrderIssue $issue) use ($customer): void {
            if ($issue->return_tracking !== null) {
                throw ValidationException::withMessages(['issue' => 'The item has already been sent back, so this case needs a decision.']);
            }

            $this->finish($issue, IssueStatus::Closed);
            $this->audit->record($customer, 'order_issue.withdrawn', $issue);
        });

        $this->notifyDesigner($issue, 'A problem report was withdrawn', "The customer closed case {$issue->reference}.");

        return $issue;
    }

    /** @param array{outcome: string, responsible_party?: string|null, requires_return?: bool, refund_amount_minor?: int|null, alteration_fee_minor?: int|null, note: string} $data */
    public function decide(OrderIssue $issue, User $staff, array $data): OrderIssue
    {
        Gate::forUser($staff)->authorize('moderate', $issue);

        $issue = $this->transition($issue, [IssueStatus::UnderReview], function (OrderIssue $issue) use ($staff, $data): void {
            $issue->decision_note = trim($data['note']);
            $issue->decidedBy()->associate($staff);
            $issue->decided_at = now();

            if ($data['outcome'] === 'reject') {
                $this->finish($issue, IssueStatus::Rejected);
            } else {
                $issue->remedy = IssueRemedy::from($data['outcome']);
                $issue->responsible_party = IssueParty::from((string) ($data['responsible_party'] ?? $issue->responsible_party->value));

                if ($issue->remedy === IssueRemedy::Refund) {
                    $issue->refund_amount_minor = $data['refund_amount_minor'] ?? $this->defaultRefund($issue);
                }

                $this->applyRemedy($issue, requiresReturn: $data['requires_return'] ?? false, feeMinor: $data['alteration_fee_minor'] ?? null);
            }

            $this->audit->record($staff, 'order_issue.decided', $issue, [
                'outcome' => $data['outcome'],
                'responsible_party' => $issue->responsible_party->value,
                'refund_amount_minor' => $issue->refund_amount_minor,
                'note' => $issue->decision_note,
            ]);
        });

        $message = $issue->status === IssueStatus::Rejected ? "The report was not approved: {$issue->decision_note}" : $this->nextStep($issue);
        $this->notifyCustomer($issue, 'A decision was made on your case', $message);
        $this->notifyDesigner($issue, 'A decision was made on a case', "{$issue->reference}: {$issue->status->label()}. {$issue->decision_note}");

        return $issue;
    }

    public function recordRefund(OrderIssue $issue, User $administrator, string $reference): OrderIssue
    {
        Gate::forUser($administrator)->authorize('record-refunds');

        $issue = $this->transition($issue, [IssueStatus::RefundPending], function (OrderIssue $issue) use ($administrator, $reference): void {
            if ($issue->refunds()->where('status', RefundStatus::Processing)->exists()) {
                throw ValidationException::withMessages(['refund_reference' => 'A refund for this case is already being processed.']);
            }

            $issue->refund_reference = trim($reference);
            $issue->refundedBy()->associate($administrator);
            $issue->refunded_at = now();
            $issue->save();

            $designerOrder = DesignerOrder::query()->findOrFail($issue->designer_order_id);
            $designerOrder->update(['payout_deduction_minor' => (int) $designerOrder->payout_deduction_minor + $issue->designerCostMinor()]);

            if ($designerOrder->settled_at !== null) {
                $this->finance->recoverAfterSettlement($designerOrder, $issue->designerCostMinor(), "issue:{$issue->id}", "Refund for case {$issue->reference} on {$designerOrder->reference}");
            }

            $this->finish($issue, IssueStatus::Resolved);
            Order::query()->lockForUpdate()->findOrFail($issue->order_id)->refreshRefundStatus();
            $this->audit->record($administrator, 'order_issue.refunded', $issue, [
                'refund_amount_minor' => $issue->remedy === IssueRemedy::Refund ? $issue->refund_amount_minor : 0,
                'platform_fee_refund_minor' => $issue->platform_fee_refund_minor,
                'return_cost_minor' => $issue->reimbursementMinor(),
                'refund_reference' => $issue->refund_reference,
            ]);
        });

        $this->notifyCustomer($issue, 'Your refund has been sent', OrderIssue::formatMinor($issue->amountDueMinor())." was sent for case {$issue->reference}.");
        $this->notifyDesigner($issue, 'A refund was completed', OrderIssue::formatMinor($issue->designerCostMinor()).' was deducted from this order\'s payout.');

        return $issue;
    }

    public function addMessage(OrderIssue $issue, User $author, string $body, bool $internal): void
    {
        if ($internal) {
            Gate::forUser($author)->authorize('moderate', $issue);
        }

        if (! $issue->status->isOpen() && ! $internal) {
            throw ValidationException::withMessages(['body' => 'This case is closed.']);
        }

        $issue->messages()->create(['user_id' => $author->id, 'body' => trim($body), 'is_internal' => $internal]);

        if ($internal) {
            return;
        }

        if ($author->id !== $issue->order->user_id) {
            $this->notifyCustomer($issue, 'New message on your case', "{$issue->reference} has a new message.");
        }

        if ($author->id !== $issue->designerOrder->designerProfile?->user_id) {
            $this->notifyDesigner($issue, 'New message on a case', "{$issue->reference} has a new message.");
        }
    }

    /**
     * Move cases on when the responsible party misses a deadline.
     */
    public function processOverdue(): int
    {
        $processed = 0;

        OrderIssue::query()->open()->whereNotNull('due_at')->where('due_at', '<=', now())->chunkById(100, function ($issues) use (&$processed): void {
            foreach ($issues as $issue) {
                try {
                    $this->expire($issue);
                    $processed++;
                } catch (ValidationException) {
                    continue;
                }
            }
        });

        return $processed;
    }

    private function expire(OrderIssue $issue): void
    {
        $missedStatus = $issue->status;

        $issue = $this->transition($issue, [$missedStatus], function (OrderIssue $issue) use ($missedStatus): void {
            match ($missedStatus) {
                IssueStatus::AwaitingReturn, IssueStatus::AwaitingFeeAcceptance => $this->finish($issue, IssueStatus::Closed),
                IssueStatus::AlterationReturned => $this->closeAlteration($issue),
                default => $this->moveTo($issue, IssueStatus::UnderReview),
            };
            $this->audit->record(null, 'order_issue.deadline_missed', $issue, ['step' => $missedStatus->value]);
        });

        $message = match ($issue->status) {
            IssueStatus::UnderReview => 'A deadline was missed, so our team will decide the next step.',
            IssueStatus::Closed => 'The case was closed because the next step was not completed in time.',
            default => 'The case was completed because no further problem was reported.',
        };
        $this->notifyCustomer($issue, 'Your case has been updated', $message);
        $this->notifyDesigner($issue, 'A case has been updated', $message);

        if ($issue->status->isOpen()) {
            $this->notifyStaff($issue);
        }
    }

    private function applyRemedy(OrderIssue $issue, bool $requiresReturn, ?int $feeMinor): void
    {
        if ($issue->remedy === IssueRemedy::PaidAlteration) {
            if ($feeMinor === null || $feeMinor < 10000) {
                throw ValidationException::withMessages(['alteration_fee' => 'Enter an alteration price of at least ₦100.']);
            }

            $issue->alteration_fee_minor = $feeMinor;
            $this->moveTo($issue, IssueStatus::AwaitingFeeAcceptance);

            return;
        }

        if ($issue->remedy === IssueRemedy::Refund) {
            $refundable = $this->refundableMinor($issue);

            if ((int) $issue->refund_amount_minor < 1 || (int) $issue->refund_amount_minor > $refundable) {
                throw ValidationException::withMessages(['refund_amount' => 'The refund must be between ₦0.01 and '.OrderIssue::formatMinor($refundable).'.']);
            }

            $issue->platform_fee_refund_minor = $this->feeRefund($issue);
            $alreadyReturned = $issue->return_tracking !== null;
            $this->moveTo($issue, $requiresReturn && ! $alreadyReturned ? IssueStatus::AwaitingReturn : IssueStatus::RefundPending);

            return;
        }

        $this->moveTo($issue, IssueStatus::AwaitingReturn);
    }

    private function closeAlteration(OrderIssue $issue): void
    {
        if ($issue->reimbursementMinor() > 0) {
            $this->moveTo($issue, IssueStatus::RefundPending);

            return;
        }

        $this->finish($issue, IssueStatus::Resolved);
    }

    private function moveTo(OrderIssue $issue, IssueStatus $status): void
    {
        $issue->status = $status;
        $issue->due_at = $this->dueAt($status);
        $issue->save();
    }

    private function finish(OrderIssue $issue, IssueStatus $status): void
    {
        $issue->status = $status;
        $issue->due_at = null;
        $issue->resolved_at = now();
        $issue->save();

        $this->reportWindows->refreshPayout(DesignerOrder::query()->lockForUpdate()->findOrFail($issue->designer_order_id));
    }

    /**
     * @param  list<IssueStatus>  $allowed
     * @param  Closure(OrderIssue): void  $change
     */
    private function transition(OrderIssue $issue, array $allowed, Closure $change): OrderIssue
    {
        return DB::transaction(function () use ($issue, $allowed, $change): OrderIssue {
            DesignerOrder::query()->lockForUpdate()->findOrFail($issue->designer_order_id);
            $lockedIssue = OrderIssue::query()->lockForUpdate()->findOrFail($issue->id);

            if (! in_array($lockedIssue->status, $allowed, true)) {
                throw ValidationException::withMessages(['issue' => 'This case has already moved on. Refresh the page to see the next step.']);
            }

            $change($lockedIssue);

            return $lockedIssue->refresh();
        });
    }

    /**
     * Keep uploaded files only when the surrounding work succeeds.
     *
     * @param  Closure(Closure): OrderIssue  $work
     */
    private function storingFiles(Closure $work): OrderIssue
    {
        $paths = [];
        $store = function (OrderIssue $issue, UploadedFile $file, User $uploader, string $kind) use (&$paths): void {
            $path = $file->store("order-issues/{$issue->id}", 'local');

            if (! is_string($path)) {
                throw ValidationException::withMessages(['photos' => 'A file could not be stored. Please try again.']);
            }

            $paths[] = $path;
            $issue->attachments()->create([
                'uploaded_by_user_id' => $uploader->id,
                'kind' => $kind,
                'path' => $path,
                'original_name' => basename(Str::ascii($file->getClientOriginalName())),
                'mime' => $file->getMimeType() ?: 'application/octet-stream',
            ]);
        };

        try {
            return $work($store);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($paths);

            throw $exception;
        }
    }

    private function refundableMinor(OrderIssue $issue): int
    {
        $refunded = (int) OrderIssue::query()
            ->where('designer_order_id', $issue->designer_order_id)
            ->whereKeyNot($issue->id)
            ->where('remedy', IssueRemedy::Refund)
            ->whereNotNull('refunded_at')
            ->sum('refund_amount_minor');

        return max(0, $issue->designerOrder->total_minor - $refunded);
    }

    private function defaultRefund(OrderIssue $issue): int
    {
        $designerOrder = $issue->designerOrder;
        $item = $issue->item;
        $coversWholeOrder = $item === null || $designerOrder->items()->count() === 1;
        $amount = $item === null ? $designerOrder->subtotal_minor : $item->line_total_minor;

        if ($coversWholeOrder && $issue->responsible_party === IssueParty::Designer) {
            $amount += $designerOrder->delivery_fee_minor;
        }

        return min($amount, $this->refundableMinor($issue));
    }

    /**
     * Return the customer's platform fee for the refunded items unless they changed their mind.
     */
    private function feeRefund(OrderIssue $issue): int
    {
        if ($issue->remedy !== IssueRemedy::Refund || $issue->responsible_party !== IssueParty::Designer) {
            return 0;
        }

        return $this->platformFee->shareFor($issue->designerOrder, min((int) $issue->refund_amount_minor, $issue->designerOrder->subtotal_minor));
    }

    private function returnStock(OrderIssue $issue): void
    {
        $issue->designerOrder->items()
            ->when($issue->order_item_id, fn ($query, int $itemId) => $query->whereKey($itemId))
            ->whereNotNull('product_variant_id')
            ->get()
            ->each(fn ($item): int => ProductVariant::query()->whereKey($item->product_variant_id)->increment('stock_quantity', $item->quantity));
    }

    private function createAlterationOrder(OrderIssue $issue, User $customer): Order
    {
        $original = $issue->order;
        $designerOrder = $issue->designerOrder;
        $fee = (int) $issue->alteration_fee_minor;
        $needsQuote = $designerOrder->fulfilment_method->requiresQuote();
        $status = $needsQuote ? OrderStatus::AwaitingDeliveryQuote : OrderStatus::AwaitingPayment;

        $order = Order::query()->create([
            ...$original->only(['contact_name', 'contact_email', 'contact_phone', 'address_line_one', 'address_line_two', 'city', 'state', 'delivery_instructions']),
            'user_id' => $customer->id,
            'order_number' => $issue->reference.'-ALT',
            'status' => $status,
            'payment_status' => PaymentStatus::Pending,
            'currency' => $original->currency,
            'subtotal_minor' => $fee,
            'delivery_fee_minor' => 0,
            'total_minor' => $fee,
            'customer_note' => "Alteration for {$designerOrder->reference}.",
            'placed_at' => now(),
        ]);
        $alteration = $order->designerOrders()->create([
            'designer_profile_id' => $designerOrder->designer_profile_id,
            'reference' => $order->order_number.'-01',
            'designer_brand_name' => $designerOrder->designer_brand_name,
            'status' => $status,
            'fulfilment_method' => $designerOrder->fulfilment_method,
            'subtotal_minor' => $fee,
            'delivery_fee_minor' => 0,
            'total_minor' => $fee,
            'pickup_address' => $designerOrder->fulfilment_method === FulfilmentMethod::Pickup ? $designerOrder->pickup_address : null,
        ]);
        $alteration->items()->create([
            'product_name' => 'Alteration: '.($issue->item->product_name ?? $designerOrder->reference),
            'designer_brand_name' => $designerOrder->designer_brand_name,
            'sku' => $issue->reference,
            'size' => 'Custom',
            'color_name' => 'As delivered',
            'unit_price_minor' => $fee,
            'quantity' => 1,
            'line_total_minor' => $fee,
        ]);

        if ($needsQuote) {
            $alteration->deliveryQuote()->create([
                'status' => DeliveryQuoteStatus::Requested,
                'fulfilment_method' => $designerOrder->fulfilment_method,
                'origin_state' => $designerOrder->designerProfile?->state,
                'origin_city' => $designerOrder->designerProfile?->city,
                'destination_state' => $original->state,
                'destination_city' => $original->city,
            ]);
        }

        return $order;
    }

    private function nextStep(OrderIssue $issue): string
    {
        return match ($issue->status) {
            IssueStatus::AwaitingReturn => 'Send the item back and add the tracking details within '.$this->deadlineDays(IssueStatus::AwaitingReturn).' days.',
            IssueStatus::AwaitingFeeAcceptance => 'The alteration costs '.OrderIssue::formatMinor($issue->alteration_fee_minor).'. Accept it to continue.',
            IssueStatus::RefundPending => 'A refund of '.OrderIssue::formatMinor($issue->amountDueMinor()).' is being arranged.',
            IssueStatus::InAlteration => 'The designer is now altering it.',
            default => "Your case is now: {$issue->status->label()}.",
        };
    }

    private function deadlineDays(IssueStatus $status): int
    {
        return (int) config("marketplace.issue_deadline_days.{$status->value}", 0);
    }

    private function dueAt(IssueStatus $status): ?CarbonImmutable
    {
        $days = $this->deadlineDays($status);

        return $days > 0 ? CarbonImmutable::now()->addDays($days) : null;
    }

    private function uniqueReference(): string
    {
        do {
            $reference = 'ASX-CASE-'.Str::upper(Str::random(8));
        } while (OrderIssue::query()->where('reference', $reference)->exists());

        return $reference;
    }

    private function notifyCustomer(OrderIssue $issue, string $heading, string $body): void
    {
        $issue->order->user?->notify(new OrderIssueUpdated($issue->reference, $heading, $body));
    }

    private function notifyDesigner(OrderIssue $issue, string $heading, string $body): void
    {
        $issue->designerOrder->designerProfile?->user?->notify(new OrderIssueUpdated($issue->reference, $heading, $body));
    }

    private function notifyStaff(OrderIssue $issue): void
    {
        User::query()
            ->whereIn('role', [UserRole::Staff, UserRole::Administrator])
            ->each(fn (User $member) => $member->notify(new OrderIssueUpdated($issue->reference, 'A case needs attention', "{$issue->reference} is {$issue->status->label()}.")));
    }
}
