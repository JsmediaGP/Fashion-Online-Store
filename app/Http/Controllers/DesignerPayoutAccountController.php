<?php

namespace App\Http\Controllers;

use App\Contracts\BankDirectory;
use App\Http\Requests\ResolveBankAccountRequest;
use App\Http\Requests\SubmitPayoutAccountRequest;
use App\Models\DesignerProfile;
use App\Models\User;
use App\Services\PayoutAccountService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DesignerPayoutAccountController extends Controller
{
    public function edit(Request $request, BankDirectory $bankDirectory): View
    {
        $profile = $this->profile($request);

        return view('designer.payout-account', [
            'account' => $profile->payoutAccount,
            'banks' => $bankDirectory->banks(),
            'designerName' => $profile->user->name,
            'brandName' => $profile->brand_name,
        ]);
    }

    /**
     * Return the name the bank holds for an account, so the form can show it before saving.
     */
    public function resolve(ResolveBankAccountRequest $request, PayoutAccountService $accounts): JsonResponse
    {
        /** @var User $designer */
        $designer = $request->user();
        $accountName = $accounts->lookUpAccountName(
            $request->string('bank_code')->toString(),
            $request->string('account_number')->toString(),
        );

        return response()->json([
            'account_name' => $accountName,
            'name_matches' => $accounts->nameMatchesDesigner($accountName, $this->profile($request), $designer),
        ]);
    }

    public function update(SubmitPayoutAccountRequest $request, PayoutAccountService $accounts): RedirectResponse
    {
        /** @var User $designer */
        $designer = $request->user();
        $account = $accounts->submit($this->profile($request), $designer, [
            'bank_code' => $request->string('bank_code')->toString(),
            'account_number' => $request->string('account_number')->toString(),
        ]);

        return to_route('designer.payout-account')->with('status', $account->isVerified()
            ? 'Your bank details are saved and verified. Asonex can now send your earnings to this account.'
            : 'Your bank details are saved. Because the account name does not match your name or business, Asonex will check it before sending payouts.');
    }

    private function profile(Request $request): DesignerProfile
    {
        /** @var User $user */
        $user = $request->user();

        return $user->designerProfile()->firstOrFail();
    }
}
