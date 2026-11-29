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
        $fittingAppointment->update(['status' => $status, 'responded_at' => now()]);
        $customRequest->designerProfile->user->notify(new CustomRequestUpdated('Fitting response', "The customer {$status->value} the fitting for {$customRequest->reference}.", route('designer.custom-requests.show', $customRequest)));

        return back()->with('status', 'Fitting response saved.');
    }
}
