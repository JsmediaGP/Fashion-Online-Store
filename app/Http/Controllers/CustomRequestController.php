<?php

namespace App\Http\Controllers;

use App\Enums\FabricSource;
use App\Enums\NigeriaState;
use App\Http\Requests\StoreCustomRequestRequest;
use App\Models\CustomRequest;
use App\Models\DesignerProfile;
use App\Models\MeasurementProfile;
use App\Models\User;
use App\Services\AuthenticationRedirector;
use App\Services\CustomRequestService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CustomRequestController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $customRequests = $user->customRequests()->with(['designerProfile', 'acceptedQuote', 'designerOrder.order'])->latest()->paginate(12);

        return view('account.custom-requests.index', compact('customRequests'));
    }

    public function create(Request $request, DesignerProfile $designerProfile, AuthenticationRedirector $redirector): View|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        if (! $redirector->usesMarketplace($user)) {
            return to_route('designer.studio');
        }
        abort_unless($designerProfile->is_published && $designerProfile->offers_custom_orders, 404);

        return view('account.custom-requests.create', [
            'designer' => $designerProfile,
            'profiles' => $user->measurementProfiles()->latest()->get(),
            'fabricSources' => FabricSource::cases(),
            'states' => NigeriaState::cases(),
        ]);
    }

    public function store(StoreCustomRequestRequest $request, CustomRequestService $service): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $designer = DesignerProfile::query()->findOrFail($request->integer('designer_profile_id'));
        $profile = $request->filled('measurement_profile_id') ? MeasurementProfile::query()->findOrFail($request->integer('measurement_profile_id')) : null;
        $customRequest = $service->create($user, $designer, $profile, $request->validated(), $request->file('reference_images', []));

        return to_route('account.custom-requests.show', $customRequest)->with('status', 'Your custom request has been sent to the designer.');
    }

    public function show(Request $request, CustomRequest $customRequest): View
    {
        abort_unless($customRequest->user_id === $request->user()->id, 404);
        $customRequest->load(['designerProfile', 'attachments', 'messages.user', 'quotes', 'productionUpdates.user', 'fittingAppointments', 'designerOrder.order', 'designerOrder.deliveryQuote']);

        return view('account.custom-requests.show', compact('customRequest'));
    }
}
