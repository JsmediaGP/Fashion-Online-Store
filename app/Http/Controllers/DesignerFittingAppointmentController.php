<?php

namespace App\Http\Controllers;

use App\Enums\CustomRequestStatus;
use App\Enums\FittingStatus;
use App\Http\Requests\StoreFittingAppointmentRequest;
use App\Models\CustomRequest;
use App\Models\User;
use App\Notifications\CustomRequestUpdated;
use Illuminate\Http\RedirectResponse;

class DesignerFittingAppointmentController extends Controller
{
    public function __invoke(StoreFittingAppointmentRequest $request, CustomRequest $customRequest): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->designerProfile?->id === $customRequest->designer_profile_id, 404);
        $customRequest->fittingAppointments()
            ->whereIn('status', [FittingStatus::Proposed, FittingStatus::RescheduleRequested])
            ->update(['status' => FittingStatus::Cancelled]);
        $appointment = $customRequest->fittingAppointments()->create([
            ...$request->validated(),
            'proposed_by_user_id' => $user->id,
            'status' => FittingStatus::Proposed,
        ]);
        $customRequest->update(['status' => CustomRequestStatus::Fitting]);
        $customRequest->user->notify(new CustomRequestUpdated('Fitting proposed', "A fitting was proposed for {$appointment->scheduled_at->format('D, j M Y g:i A')}.", route('account.custom-requests.show', $customRequest)));

        return back()->with('status', 'Fitting appointment proposed.');
    }
}
