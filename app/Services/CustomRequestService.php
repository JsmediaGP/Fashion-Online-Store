<?php

namespace App\Services;

use App\Enums\CustomQuoteStatus;
use App\Enums\CustomRequestStatus;
use App\Enums\DesignerProfileStatus;
use App\Enums\FulfilmentMethod;
use App\Models\CustomRequest;
use App\Models\DesignerProfile;
use App\Models\MeasurementProfile;
use App\Models\User;
use App\Notifications\CustomRequestUpdated;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class CustomRequestService
{
    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $images
     */
    public function create(User $user, DesignerProfile $designer, ?MeasurementProfile $profile, array $data, array $images): CustomRequest
    {
        if ($designer->status !== DesignerProfileStatus::Active || ! $designer->is_published || ! $designer->offers_custom_orders) {
            throw ValidationException::withMessages(['designer_profile_id' => 'This designer is not accepting custom requests.']);
        }

        if ($profile !== null && $profile->user_id !== $user->id) {
            throw ValidationException::withMessages(['measurement_profile_id' => 'Choose one of your own measurement profiles.']);
        }

        $method = FulfilmentMethod::from($data['fulfilment_method']);
        if ($method === FulfilmentMethod::Pickup && ! $designer->pickup_available) {
            throw ValidationException::withMessages(['fulfilment_method' => 'This designer does not offer pickup.']);
        }
        if ($method->requiresQuote() && ! $designer->delivery_available) {
            throw ValidationException::withMessages(['fulfilment_method' => 'This designer does not offer delivery.']);
        }

        $storedPaths = [];

        try {
            $customRequest = DB::transaction(function () use ($user, $designer, $profile, $data, $images, &$storedPaths): CustomRequest {
                $snapshot = $profile !== null
                    ? ['unit' => $profile->unit, 'measurements' => $profile->measurements, 'notes' => $profile->notes]
                    : ['unit' => $data['measurement_unit'], 'measurements' => array_filter($data['measurements'] ?? [], fn (mixed $value): bool => filled($value))];

                $request = CustomRequest::create([
                    ...collect($data)->except(['reference_images', 'measurements', 'measurement_unit', 'budget_min', 'budget_max'])->all(),
                    'user_id' => $user->id,
                    'designer_profile_id' => $designer->id,
                    'measurement_profile_id' => $profile?->id,
                    'reference' => $this->reference(),
                    'status' => CustomRequestStatus::Submitted,
                    'budget_min_minor' => $this->minorUnits($data['budget_min'] ?? null),
                    'budget_max_minor' => $this->minorUnits($data['budget_max'] ?? null),
                    'measurement_snapshot' => $snapshot,
                    'submitted_at' => now(),
                ]);

                foreach ($images as $image) {
                    $path = $image->store("custom-requests/{$request->id}/references", 'local');
                    if (! is_string($path)) {
                        throw ValidationException::withMessages(['reference_images' => 'A reference image could not be stored.']);
                    }
                    $storedPaths[] = $path;
                    $request->attachments()->create([
                        'uploaded_by_user_id' => $user->id,
                        'kind' => 'reference',
                        'path' => $path,
                        'original_name' => basename($image->getClientOriginalName()),
                        'mime' => $image->getMimeType() ?: 'application/octet-stream',
                        'size' => $image->getSize(),
                    ]);
                }

                return $request->load(['designerProfile.user', 'attachments']);
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($storedPaths);
            throw $exception;
        }

        $customRequest->designerProfile->user->notify(new CustomRequestUpdated(
            'New custom request',
            "{$user->name} submitted {$customRequest->reference}.",
            route('designer.custom-requests.show', $customRequest),
        ));

        return $customRequest;
    }

    public function startReview(CustomRequest $customRequest): CustomRequest
    {
        return DB::transaction(function () use ($customRequest): CustomRequest {
            $lockedRequest = CustomRequest::query()->lockForUpdate()->findOrFail($customRequest->id);

            if (! in_array($lockedRequest->status, [CustomRequestStatus::Submitted, CustomRequestStatus::ChangesRequested], true)) {
                throw ValidationException::withMessages(['decision' => 'This request is not waiting for a review.']);
            }

            $lockedRequest->update(['status' => CustomRequestStatus::Reviewing]);

            return $lockedRequest;
        });
    }

    public function decline(CustomRequest $customRequest, User $designer, string $reason): CustomRequest
    {
        return DB::transaction(function () use ($customRequest, $designer, $reason): CustomRequest {
            $lockedRequest = CustomRequest::query()->lockForUpdate()->findOrFail($customRequest->id);

            if (! $lockedRequest->status->isBeforeAgreement()) {
                throw ValidationException::withMessages(['decision' => 'This request can no longer be declined. Cancel the linked order instead.']);
            }

            $lockedRequest->quotes()
                ->where('status', CustomQuoteStatus::Sent)
                ->update(['status' => CustomQuoteStatus::Superseded]);
            $lockedRequest->update(['status' => CustomRequestStatus::Declined, 'declined_at' => now()]);
            $lockedRequest->messages()->create(['user_id' => $designer->id, 'body' => $reason]);

            return $lockedRequest;
        });
    }

    private function reference(): string
    {
        do {
            $reference = 'ASX-CUS-'.now()->format('ymd').'-'.Str::upper(Str::random(6));
        } while (CustomRequest::query()->where('reference', $reference)->exists());

        return $reference;
    }

    private function minorUnits(mixed $amount): ?int
    {
        if ($amount === null || $amount === '') {
            return null;
        }

        return (int) round((float) $amount * 100);
    }
}
