<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCustomQuoteRequest;
use App\Models\CustomRequest;
use App\Models\User;
use App\Services\CustomQuoteService;
use Illuminate\Http\RedirectResponse;

class DesignerCustomQuoteController extends Controller
{
    public function __invoke(StoreCustomQuoteRequest $request, CustomRequest $customRequest, CustomQuoteService $service): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $profile = $user->designerProfile()->firstOrFail();
        $service->send($customRequest, $profile, $request->validated());

        return back()->with('status', 'Quote sent to the customer.');
    }
}
