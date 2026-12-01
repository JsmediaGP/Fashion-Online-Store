<?php

namespace App\Services;

use App\Enums\ProductStatus;
use App\Models\Product;
use App\Models\User;
use App\Notifications\ProductTakenDown;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ProductModerationService
{
    public function __construct(private AuditLogger $audit) {}

    public function takeDown(Product $product, User $actor, string $reason): void
    {
        Gate::forUser($actor)->authorize('moderate-products');
        $reason = trim($reason);

        DB::transaction(function () use ($product, $actor, $reason): void {
            $lockedProduct = Product::query()->lockForUpdate()->findOrFail($product->id);

            if ($lockedProduct->status !== ProductStatus::Published) {
                throw ValidationException::withMessages(['reason' => 'Only a published product can be taken down.']);
            }

            $lockedProduct->update([
                'status' => ProductStatus::TakenDown,
                'taken_down_at' => now(),
                'takedown_reason' => $reason,
            ]);
            $this->audit->record($actor, 'product.taken_down', $lockedProduct, ['reason' => $reason]);
        });

        $product->refresh()->designerProfile?->user?->notify(new ProductTakenDown($product->name, $reason));
    }

    public function restore(Product $product, User $actor): void
    {
        Gate::forUser($actor)->authorize('moderate-products');

        DB::transaction(function () use ($product, $actor): void {
            $lockedProduct = Product::query()->lockForUpdate()->findOrFail($product->id);

            if ($lockedProduct->status !== ProductStatus::TakenDown) {
                throw ValidationException::withMessages(['reason' => 'This product has not been taken down.']);
            }

            $lockedProduct->update([
                'status' => ProductStatus::Draft,
                'taken_down_at' => null,
                'takedown_reason' => null,
                'published_at' => null,
            ]);
            $this->audit->record($actor, 'product.restored', $lockedProduct);
        });

        $product->refresh()->designerProfile?->user?->notify(new ProductTakenDown($product->name, restored: true));
    }
}
