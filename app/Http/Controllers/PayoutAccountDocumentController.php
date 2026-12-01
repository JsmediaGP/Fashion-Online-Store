<?php

namespace App\Http\Controllers;

use App\Models\DesignerPayoutAccount;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PayoutAccountDocumentController extends Controller
{
    public function __invoke(Request $request, DesignerPayoutAccount $account, AuditLogger $audit): StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless(Gate::allows('manage-payouts') || $account->designerProfile->user_id === $user->id, 404);
        abort_unless(Storage::disk('local')->exists($account->document_path), 404);
        $audit->record($user, 'payout_account.document_viewed', $account);

        return Storage::disk('local')->download($account->document_path, $account->document_original_name, ['Content-Type' => $account->document_mime]);
    }
}
