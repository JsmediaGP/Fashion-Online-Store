<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMeasurementProfileRequest;
use App\Http\Requests\UpdateMeasurementProfileRequest;
use App\Models\MeasurementProfile;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MeasurementProfileController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('account.measurements.index', ['profiles' => $user->measurementProfiles()->latest()->get()]);
    }

    public function store(StoreMeasurementProfileRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        DB::transaction(function () use ($request, $user): void {
            if ($request->boolean('is_default')) {
                $user->measurementProfiles()->update(['is_default' => false]);
            }
            $user->measurementProfiles()->create($request->validated());
        });

        return back()->with('status', 'Measurement profile saved securely.');
    }

    public function update(UpdateMeasurementProfileRequest $request, MeasurementProfile $measurementProfile): RedirectResponse
    {
        abort_unless($measurementProfile->user_id === $request->user()->id, 404);
        DB::transaction(function () use ($request, $measurementProfile): void {
            if ($request->boolean('is_default')) {
                $measurementProfile->user->measurementProfiles()->update(['is_default' => false]);
            }
            $measurementProfile->update($request->validated());
        });

        return back()->with('status', 'Measurement profile updated.');
    }

    public function destroy(Request $request, MeasurementProfile $measurementProfile): RedirectResponse
    {
        abort_unless($measurementProfile->user_id === $request->user()->id, 404);
        $measurementProfile->delete();

        return back()->with('status', 'Measurement profile removed.');
    }
}
