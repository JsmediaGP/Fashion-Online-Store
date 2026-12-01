<?php

namespace App\Services;

use App\Enums\CustomRequestStatus;
use App\Enums\FulfilmentConfirmationMethod;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\DesignerOrder;
use App\Models\Order;
use App\Models\OrderFulfilment;
use App\Models\User;
use App\Notifications\OrderDeliveryConfirmed;
use App\Notifications\OrderDispatched;
use App\Notifications\OrderReadyForPickup;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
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

        return $fulfilment;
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

    private function downloadName(UploadedFile $proof): string
    {
        $name = basename(Str::ascii($proof->getClientOriginalName()));
        $name = Str::replaceMatches('/[^A-Za-z0-9._-]/', '-', $name);

        return $name === '' ? 'dispatch-proof' : $name;
    }

    private function nullableTrim(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
