<?php

namespace App\Http\Controllers;

use App\Enums\CustomRequestStatus;
use App\Models\CustomRequest;
use App\Models\DesignerProfile;
use App\Models\User;
use App\Notifications\CustomRequestUpdated;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DesignerCustomRequestController extends Controller
{
    public function index(Request $request): View
    {
        $profile = $this->profile($request);
        $customRequests = $profile->customRequests()->with('user')->latest()->paginate(15);

        return view('designer.custom-requests.index', compact('customRequests'));
    }

    public function show(Request $request, CustomRequest $customRequest): View
    {
        $profile = $this->profile($request);
        abort_unless($customRequest->designer_profile_id === $profile->id, 404);
        $customRequest->load(['user', 'attachments', 'messages.user', 'quotes', 'productionUpdates.user', 'fittingAppointments', 'designerOrder.order', 'designerOrder.deliveryQuote']);

        return view('designer.custom-requests.show', compact('customRequest'));
    }

    public function update(Request $request, CustomRequest $customRequest): RedirectResponse
    {
        $profile = $this->profile($request);
        abort_unless($customRequest->designer_profile_id === $profile->id, 404);
        $data = $request->validate(['decision' => ['required', 'in:review,decline'], 'reason' => ['nullable', 'required_if:decision,decline', 'string', 'max:1000']]);
        $status = $data['decision'] === 'review' ? CustomRequestStatus::Reviewing : CustomRequestStatus::Declined;
        $customRequest->update(['status' => $status, 'declined_at' => $status === CustomRequestStatus::Declined ? now() : null]);
        if ($status === CustomRequestStatus::Declined) {
            $customRequest->messages()->create(['user_id' => $request->user()->id, 'body' => $data['reason']]);
        }
        $customRequest->user->notify(new CustomRequestUpdated('Custom request updated', "{$profile->brand_name} updated {$customRequest->reference} to {$status->label()}.", route('account.custom-requests.show', $customRequest)));

        return back()->with('status', 'Request updated.');
    }

    private function profile(Request $request): DesignerProfile
    {
        /** @var User $user */
        $user = $request->user();

        return $user->designerProfile()->firstOrFail();
    }
}
