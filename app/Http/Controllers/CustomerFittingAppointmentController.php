<?php

namespace App\Http\Controllers;

use App\Enums\FittingStatus;
use App\Http\Requests\UpdateFittingAppointmentRequest;
use App\Models\CustomRequest;
use App\Models\FittingAppointment;
use App\Notifications\CustomRequestUpdated;
use Illuminate\Http\RedirectResponse;

class CustomerFittingAppointmentController extends Controller
{
    public function update(UpdateFittingAppointmentRequest $request, CustomRequest $customRequest, FittingAppointment $fittingAppointment): RedirectResponse
    {
        abort_unless($customRequest->user_id === $request->user()->id && $fittingAppointment->custom_request_id === $customRequest->id, 404);
        abort_unless($fittingAppointment->status === FittingStatus::Proposed, 422);
        $status = FittingStatus::from($request->validated('status'));
        $fittingAppointment->update([
            'status' => $status,
            'requested_scheduled_at' => $status === FittingStatus::RescheduleRequested ? $request->date('requested_scheduled_at') : null,
            'response_note' => $request->validated('response_note'),
            'responded_at' => now(),
        ]);
        $message = match ($status) {
            FittingStatus::Accepted => "The customer accepted the fitting for {$customRequest->reference}.",
            FittingStatus::Declined => "The customer declined the fitting for {$customRequest->reference}.",
            FittingStatus::RescheduleRequested => "The customer requested another fitting time for {$customRequest->reference}.",
            default => "The customer responded to the fitting for {$customRequest->reference}.",
        };
        $customRequest->designerProfile->user->notify(new CustomRequestUpdated('Fitting response', $message, route('designer.custom-requests.show', $customRequest)));

        return back()->with('status', 'Fitting response saved.');
    }
}
