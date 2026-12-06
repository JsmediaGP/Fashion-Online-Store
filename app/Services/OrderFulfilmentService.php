<?php

namespace App\Services;

use App\Enums\CustomRequestStatus;
use App\Enums\FulfilmentConfirmationMethod;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\DesignerOrder;
use App\Models\Order;
use App\Models\OrderFulfilment;
use App\Models\User;
use App\Notifications\DeliveryUpdated;
use App\Notifications\OrderDeliveryConfirmed;
use App\Notifications\OrderDispatched;
use App\Notifications\OrderReadyForPickup;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class OrderFulfilmentService
{
    public function __construct(
        private DesignerOrderWorkflow $workflow,
        private ReportWindowService $reportWindows,
        private AuditLogger $audit,
        private OrderCancellationService $cancellations,
    ) {}

    /** @param array<string, mixed> $data */
    public function dispatch(DesignerOrder $designerOrder, array $data, UploadedFile $proof): OrderFulfilment
    {
        $proofPath = $proof->store("fulfilment-proofs/{$designerOrder->id}", 'local');

        if (! is_string($proofPath)) {
            throw ValidationException::withMessages([
                'dispatch_proof' => 'The dispatch proof could not be stored. Please try again.',
            ]);
        }

        try {
            $fulfilment = DB::transaction(function () use ($designerOrder, $data, $proof, $proofPath): OrderFulfilment {
                $lockedOrder = DesignerOrder::query()->lockForUpdate()->findOrFail($designerOrder->id);
                $parentOrder = Order::query()->lockForUpdate()->findOrFail($lockedOrder->order_id);

                if ($parentOrder->payment_status !== PaymentStatus::Paid) {
                    throw ValidationException::withMessages([
                        'dispatch' => 'This order cannot be dispatched until payment is confirmed.',
                    ]);
                }

                $this->workflow->ensureNoPendingCancellation($lockedOrder);

                if ($lockedOrder->status !== OrderStatus::Processing || ! $lockedOrder->fulfilment_method->requiresQuote()) {
                    throw ValidationException::withMessages([
                        'dispatch' => 'Only a paid delivery order that is being processed can be dispatched.',
                    ]);
                }

                $confirmationCode = $this->confirmationCode();
                $fulfilment = $lockedOrder->fulfilment()->create([
                    'provider_name' => $this->nullableTrim($data['provider_name'] ?? null),
                    'service_name' => $this->nullableTrim($data['service_name'] ?? null),
                    'tracking_reference' => $this->nullableTrim($data['tracking_reference'] ?? null),
                    'waybill_number' => $this->nullableTrim($data['waybill_number'] ?? null),
                    'proof_path' => $proofPath,
                    'proof_original_name' => $this->downloadName($proof),
                    'proof_mime' => $proof->getMimeType() ?: 'application/octet-stream',
                    'confirmation_code' => $confirmationCode,
                    'confirmation_code_hash' => Hash::make($confirmationCode),
                    'expected_delivery_at' => $data['expected_delivery_at'],
                    'dispatched_at' => now(),
                ]);

                $lockedOrder->update([
                    'status' => OrderStatus::Shipped,
                    'tracking_reference' => $fulfilment->tracking_reference ?? $fulfilment->waybill_number,
                    'fulfilment_note' => $this->nullableTrim($data['fulfilment_note'] ?? null),
                    'shipped_at' => now(),
                ]);
                $this->workflow->synchronizeParentStatus($parentOrder);

                return $fulfilment->refresh()->load('designerOrder.order.user');
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($proofPath);

            throw $exception;
        }

        $fulfilment->designerOrder->order->user?->notify(new OrderDispatched(
            $fulfilment->designerOrder->order->order_number,
            $fulfilment->designerOrder->reference,
            $fulfilment->designerOrder->designer_brand_name,
        ));

        return $fulfilment;
    }

    /** @param array<string, mixed> $data */
    public function readyForPickup(DesignerOrder $designerOrder, array $data): OrderFulfilment
    {
        $fulfilment = DB::transaction(function () use ($designerOrder, $data): OrderFulfilment {
            $confirmationCode = $this->confirmationCode();
            $updatedOrder = $this->workflow->transition($designerOrder, OrderStatus::ReadyForPickup, $data);

            return $updatedOrder->fulfilment()->create([
                'confirmation_code' => $confirmationCode,
                'confirmation_code_hash' => Hash::make($confirmationCode),
                'ready_for_pickup_at' => now(),
            ])->load('designerOrder.order.user');
        });

        $fulfilment->designerOrder->order->user?->notify(new OrderReadyForPickup(
            $fulfilment->designerOrder->order->order_number,
            $fulfilment->designerOrder->reference,
            $fulfilment->designerOrder->designer_brand_name,
        ));

        return $fulfilment;
    }

    public function confirmByCustomer(DesignerOrder $designerOrder, User $customer): OrderFulfilment
    {
        $fulfilment = $this->complete(
            $designerOrder,
            $customer,
            FulfilmentConfirmationMethod::CustomerAccount,
        );

        $fulfilment->designerOrder->designerProfile?->user?->notify(new OrderDeliveryConfirmed(
            $fulfilment->designerOrder->reference,
            $customer->name,
        ));
        $this->notifyReportWindow($fulfilment->designerOrder);

        return $fulfilment;
    }

    public function confirmByCode(DesignerOrder $designerOrder, string $code, User $designer): OrderFulfilment
    {
        $error = null;
        $fulfilment = DB::transaction(function () use ($designerOrder, $code, $designer, &$error): OrderFulfilment {
            $lockedOrder = DesignerOrder::query()->lockForUpdate()->findOrFail($designerOrder->id);
            $fulfilment = OrderFulfilment::query()
                ->whereBelongsTo($lockedOrder)
                ->lockForUpdate()
                ->firstOrFail();

            if ($fulfilment->confirmation_attempts >= 5) {
                $error = 'Too many incorrect attempts. Ask the customer to confirm delivery from their account.';

                return $fulfilment;
            }

            if (! Hash::check($code, $fulfilment->confirmation_code_hash)) {
                $fulfilment->increment('confirmation_attempts');
                $error = 'The handover code is incorrect.';

                return $fulfilment->refresh();
            }

            return $this->completeLocked(
                $lockedOrder,
                $fulfilment,
                $designer,
                FulfilmentConfirmationMethod::HandoverCode,
            );
        });

        if ($error !== null) {
            throw ValidationException::withMessages(['confirmation_code' => $error]);
        }

        $this->notifyReportWindow($fulfilment->designerOrder);

        return $fulfilment;
    }

    /**
     * Record the designer's proof that a shipped order reached the customer. The order confirms
     * itself later unless the customer says it has not arrived.
     */
    public function markDelivered(DesignerOrder $designerOrder, User $designer, UploadedFile $proof): OrderFulfilment
    {
        $proofPath = $proof->store("fulfilment-proofs/{$designerOrder->id}", 'local');

        if (! is_string($proofPath)) {
            throw ValidationException::withMessages(['delivery_proof' => 'The delivery proof could not be stored. Please try again.']);
        }

        try {
            $fulfilment = DB::transaction(function () use ($designerOrder, $designer, $proof, $proofPath): OrderFulfilment {
                $lockedOrder = DesignerOrder::query()->lockForUpdate()->findOrFail($designerOrder->id);
                $fulfilment = OrderFulfilment::query()->whereBelongsTo($lockedOrder)->lockForUpdate()->first();

                if ($lockedOrder->status !== OrderStatus::Shipped || $fulfilment === null || $fulfilment->delivery_claimed_at !== null) {
                    throw ValidationException::withMessages(['delivery_proof' => 'Delivery proof can only be added once for an order that is on its way.']);
                }

                $previousProof = $fulfilment->delivery_proof_path;
                $fulfilment->update([
                    'delivery_proof_path' => $proofPath,
                    'delivery_proof_original_name' => $this->downloadName($proof, 'delivery-proof'),
                    'delivery_proof_mime' => $proof->getMimeType() ?: 'application/octet-stream',
                    'delivery_claimed_at' => now(),
                    'not_received_at' => null,
                    'not_received_note' => null,
                ]);
                $this->audit->record($designer, 'delivery.proof_added', $lockedOrder, ['previous_proof' => $previousProof]);

                return $fulfilment->refresh()->load('designerOrder.order.user');
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($proofPath);

            throw $exception;
        }

        $order = $fulfilment->designerOrder->order;
        $order->user?->notify(new DeliveryUpdated(
            'Has your order arrived?',
            "{$fulfilment->designerOrder->designer_brand_name} says {$fulfilment->designerOrder->reference} was delivered. If it has not reached you, tell us by {$fulfilment->autoConfirmsAt()?->format('D, j M, g:i A')}. Otherwise it is confirmed automatically.",
            route('account.orders.show', $order->order_number, false),
        ));

        return $fulfilment;
    }

    /**
     * Stop an order confirming itself because the customer says it has not arrived.
     */
    public function reportNotReceived(DesignerOrder $designerOrder, User $customer, string $note): OrderFulfilment
    {
        $fulfilment = DB::transaction(function () use ($designerOrder, $customer, $note): OrderFulfilment {
            $lockedOrder = DesignerOrder::query()->with('order')->lockForUpdate()->findOrFail($designerOrder->id);
            $fulfilment = OrderFulfilment::query()->whereBelongsTo($lockedOrder)->lockForUpdate()->first();

            abort_unless($lockedOrder->order->user_id === $customer->id, 404);

            if ($lockedOrder->status !== OrderStatus::Shipped || $fulfilment?->delivery_claimed_at === null || $fulfilment->not_received_at !== null) {
                throw ValidationException::withMessages(['not_received_note' => 'This order cannot be reported as missing now.']);
            }

            $fulfilment->update(['not_received_at' => now(), 'not_received_note' => trim($note)]);
            $this->audit->record($customer, 'delivery.not_received', $lockedOrder, ['note' => trim($note)]);

            return $fulfilment->refresh()->load('designerOrder.order', 'designerOrder.designerProfile.user');
        });

        $designerOrder = $fulfilment->designerOrder;
        $designerOrder->designerProfile?->user?->notify(new DeliveryUpdated(
            'The customer has not received an order',
            "The customer says {$designerOrder->reference} has not arrived. Asonex will check the delivery proof and may contact you. Add any courier or rider details in a message to our team.",
            route('designer.orders.show', $designerOrder->reference, false),
        ));
        User::query()
            ->whereIn('role', [UserRole::Staff, UserRole::Administrator])
            ->each(fn (User $member) => $member->notify(new DeliveryUpdated(
                'A delivery needs checking',
                "The customer says {$designerOrder->reference} has not arrived, although the designer uploaded delivery proof.",
                route('admin.orders.show', $designerOrder->order->order_number, false),
                'Open order',
            )));

        return $fulfilment;
    }

    /**
     * Settle a missing-delivery report: confirm it was delivered, ask the designer to deliver again,
     * or cancel it with a full refund that the designer pays for.
     */
    public function resolveNotReceived(DesignerOrder $designerOrder, User $staff, string $outcome, string $note): OrderFulfilment
    {
        Gate::forUser($staff)->authorize('resolve-delivery-disputes');

        if (! in_array($outcome, ['delivered', 'redeliver', 'cancel'], true)) {
            throw ValidationException::withMessages(['outcome' => 'Choose what happened to this delivery.']);
        }

        $fulfilment = DB::transaction(function () use ($designerOrder, $staff, $outcome, $note): OrderFulfilment {
            $lockedOrder = DesignerOrder::query()->lockForUpdate()->findOrFail($designerOrder->id);
            $fulfilment = OrderFulfilment::query()->whereBelongsTo($lockedOrder)->lockForUpdate()->first();

            if ($lockedOrder->status !== OrderStatus::Shipped || $fulfilment?->not_received_at === null) {
                throw ValidationException::withMessages(['outcome' => 'This delivery has already been settled.']);
            }

            $this->audit->record($staff, "delivery.team_{$outcome}", $lockedOrder, ['note' => trim($note)]);

            if ($outcome === 'delivered') {
                return $this->completeLocked($lockedOrder, $fulfilment, $staff, FulfilmentConfirmationMethod::TeamDecision);
            }

            $fulfilment->update(['delivery_claimed_at' => null, 'not_received_at' => null, 'not_received_note' => null]);

            if ($outcome === 'cancel') {
                $this->cancellations->cancelUndelivered($lockedOrder, $staff, 'Not delivered: '.trim($note));
            }

            return $fulfilment->refresh();
        });

        $designerOrder = $fulfilment->designerOrder()->with(['order.user', 'designerProfile.user'])->firstOrFail();
        $note = trim($note);
        [$customerMessage, $designerMessage] = match ($outcome) {
            'delivered' => [
                "We checked the delivery proof for {$designerOrder->reference} and found it was delivered. {$note} ".$this->reportWindowSentence($designerOrder),
                "Asonex confirmed that {$designerOrder->reference} was delivered. {$note}",
            ],
            'redeliver' => [
                "We agree that {$designerOrder->reference} has not reached you yet. The designer must deliver it. If they cannot, we will cancel it and refund you in full. {$note}",
                "Asonex found that {$designerOrder->reference} has not reached the customer. Deliver it and upload new proof, or it will be cancelled and refunded at your cost. {$note}",
            ],
            default => [
                "We cancelled {$designerOrder->reference} because it was not delivered. You will be refunded in full, including the platform fee. {$note}",
                "Asonex cancelled {$designerOrder->reference} because it was not delivered. The refund, including the platform fee, is taken from your earnings. {$note}",
            ],
        };

        $designerOrder->order->user?->notify(new DeliveryUpdated('An update on your missing order', $customerMessage, route('account.orders.show', $designerOrder->order->order_number, false)));
        $designerOrder->designerProfile?->user?->notify(new DeliveryUpdated('An update on a delivery check', $designerMessage, route('designer.orders.show', $designerOrder->reference, false)));

        return $fulfilment;
    }

    /**
     * Confirm orders whose delivery proof was not disputed in time.
     */
    public function confirmProvenDeliveries(): int
    {
        $confirmed = 0;
        $cutoff = now()->subHours((int) config('marketplace.delivery_proof_hours'));

        OrderFulfilment::query()
            ->whereNotNull('delivery_claimed_at')
            ->where('delivery_claimed_at', '<=', $cutoff)
            ->whereNull('not_received_at')
            ->whereNull('confirmed_at')
            ->whereHas('designerOrder', fn ($query) => $query->where('status', OrderStatus::Shipped))
            ->chunkById(100, function ($fulfilments) use (&$confirmed): void {
                foreach ($fulfilments as $fulfilment) {
                    $designer = $fulfilment->designerOrder->designerProfile?->user;

                    if ($designer === null) {
                        continue;
                    }

                    try {
                        $completed = $this->complete($fulfilment->designerOrder, $designer, FulfilmentConfirmationMethod::DeliveryProof);
                    } catch (ValidationException) {
                        continue;
                    }

                    $order = $completed->designerOrder->order;
                    $order->user?->notify(new DeliveryUpdated(
                        'Your order was confirmed as delivered',
                        "{$completed->designerOrder->reference} was confirmed automatically from the designer's delivery proof. ".$this->reportWindowSentence($completed->designerOrder),
                        route('account.orders.show', $order->order_number, false),
                    ));
                    $confirmed++;
                }
            });

        return $confirmed;
    }

    private function complete(
        DesignerOrder $designerOrder,
        User $user,
        FulfilmentConfirmationMethod $method,
    ): OrderFulfilment {
        return DB::transaction(function () use ($designerOrder, $user, $method): OrderFulfilment {
            $lockedOrder = DesignerOrder::query()->lockForUpdate()->findOrFail($designerOrder->id);
            $fulfilment = OrderFulfilment::query()
                ->whereBelongsTo($lockedOrder)
                ->lockForUpdate()
                ->firstOrFail();

            return $this->completeLocked($lockedOrder, $fulfilment, $user, $method);
        });
    }

    private function completeLocked(
        DesignerOrder $designerOrder,
        OrderFulfilment $fulfilment,
        User $user,
        FulfilmentConfirmationMethod $method,
    ): OrderFulfilment {
        if ($designerOrder->status === OrderStatus::Delivered) {
            return $fulfilment->load('designerOrder.designerProfile.user');
        }

        if (! in_array($designerOrder->status, [OrderStatus::Shipped, OrderStatus::ReadyForPickup], true)) {
            throw ValidationException::withMessages([
                'delivery' => 'This order is not ready for delivery confirmation.',
            ]);
        }

        $fulfilment->update([
            'confirmed_by_user_id' => $user->id,
            'confirmation_method' => $method,
            'confirmed_at' => now(),
        ]);
        $designerOrder->update([
            'status' => OrderStatus::Delivered,
            'delivered_at' => now(),
        ]);
        $this->reportWindows->start($designerOrder);
        $designerOrder->customRequest?->update(['status' => CustomRequestStatus::Completed]);
        $parentOrder = Order::query()->lockForUpdate()->findOrFail($designerOrder->order_id);
        $this->workflow->synchronizeParentStatus($parentOrder);

        return $fulfilment->refresh()->load('designerOrder.designerProfile.user');
    }

    private function confirmationCode(): string
    {
        return (string) random_int(100000, 999999);
    }

    private function downloadName(UploadedFile $proof, string $fallback = 'dispatch-proof'): string
    {
        $name = basename(Str::ascii($proof->getClientOriginalName()));
        $name = Str::replaceMatches('/[^A-Za-z0-9._-]/', '-', $name);

        return $name === '' ? $fallback : $name;
    }

    private function notifyReportWindow(DesignerOrder $designerOrder): void
    {
        $order = $designerOrder->order()->with('user')->firstOrFail();
        $order->user?->notify(new DeliveryUpdated(
            'Check your order now',
            "{$designerOrder->reference} is delivered. ".$this->reportWindowSentence($designerOrder->refresh()),
            route('account.orders.show', $order->order_number, false),
        ));
    }

    private function reportWindowSentence(DesignerOrder $designerOrder): string
    {
        return "Check it now: you can report a problem until {$designerOrder->report_window_ends_at?->format('D, j M, g:i A')}, and a faulty item until {$designerOrder->hiddenFaultDeadline()?->format('D, j M')}.";
    }

    private function nullableTrim(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
