<?php

namespace App\Http\Controllers;

use App\Enums\CustomRequestStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProductionStage;
use App\Http\Requests\StoreProductionUpdateRequest;
use App\Models\CustomRequest;
use App\Models\User;
use App\Notifications\CustomRequestUpdated;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

class DesignerProductionUpdateController extends Controller
{
    public function __invoke(StoreProductionUpdateRequest $request, CustomRequest $customRequest): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->designerProfile?->id === $customRequest->designer_profile_id, 404);
        if ($customRequest->designerOrder?->order?->payment_status !== PaymentStatus::Paid) {
            throw ValidationException::withMessages(['production' => 'Payment must be confirmed before production updates begin.']);
        }

        if (! $customRequest->status->isInProduction()) {
            throw ValidationException::withMessages(['production' => 'This request is no longer in production.']);
        }
        if ($customRequest->designerOrder->hasPendingCancellation()) {
            throw ValidationException::withMessages(['production' => 'A cancellation request is under review. Wait for the decision before continuing.']);
        }

        $data = $request->validated();
        $image = $request->file('image');
        if ($image !== null) {
            $path = $image->store("custom-requests/{$customRequest->id}/progress", 'local');
            if (! is_string($path)) {
                throw ValidationException::withMessages(['image' => 'The progress image could not be stored.']);
            }
            $data['image_path'] = $path;
            $data['image_original_name'] = basename($image->getClientOriginalName());
            $data['image_mime'] = $image->getMimeType() ?: 'application/octet-stream';
        }
        unset($data['image']);
        $customRequest->productionUpdates()->create([...$data, 'user_id' => $user->id]);
        $stage = ProductionStage::from($data['stage']);
        $status = match ($stage) {
            ProductionStage::FittingRequired => CustomRequestStatus::Fitting,
            ProductionStage::Ready => CustomRequestStatus::Ready,
            default => CustomRequestStatus::InProduction,
        };
        $customRequest->update(['status' => $status]);
        $customRequest->user->notify(new CustomRequestUpdated('Production update', "{$stage->label()}: {$customRequest->reference}", route('account.custom-requests.show', $customRequest)));

        return back()->with('status', 'Production update shared.');
    }
}
