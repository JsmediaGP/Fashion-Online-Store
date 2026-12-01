<?php

namespace App\Http\Controllers;

use App\Http\Requests\SubmitPayoutAccountRequest;
use App\Models\DesignerProfile;
use App\Models\User;
use App\Services\PayoutAccountService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

class DesignerPayoutAccountController extends Controller
{
    public function edit(Request $request): View
    {
        return view('designer.payout-account', ['account' => $this->profile($request)->payoutAccount]);
    }

    public function update(SubmitPayoutAccountRequest $request, PayoutAccountService $accounts): RedirectResponse
    {
        /** @var User $designer */
        $designer = $request->user();
        /** @var UploadedFile $document */
        $document = $request->file('document');
        $account = $accounts->submit($this->profile($request), $designer, [
            'bank_code' => $request->string('bank_code')->toString(),
            'account_number' => $request->string('account_number')->toString(),
            'account_name' => $request->string('account_name')->toString(),
            'identity_document' => $request->string('identity_document')->toString(),
        ], $document);

        return to_route('designer.payout-account')->with('status', $account->isVerified()
            ? 'Your bank details were verified automatically. We will check your ID next.'
            : 'Your details were saved and sent for checking.');
    }

    private function profile(Request $request): DesignerProfile
    {
        /** @var User $user */
        $user = $request->user();

        return $user->designerProfile()->firstOrFail();
    }
}
