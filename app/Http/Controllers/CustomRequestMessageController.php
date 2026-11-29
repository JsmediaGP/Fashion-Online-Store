<?php

namespace App\Http\Controllers;

use App\Enums\CustomQuoteStatus;
use App\Enums\CustomRequestStatus;
use App\Http\Requests\StoreCustomMessageRequest;
use App\Models\CustomRequest;
use App\Models\User;
use App\Notifications\CustomRequestUpdated;
use Illuminate\Http\RedirectResponse;

class CustomRequestMessageController extends Controller
{
    public function __invoke(StoreCustomMessageRequest $request, CustomRequest $customRequest): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $isCustomer = $customRequest->user_id === $user->id;
        $isDesigner = $user->designerProfile?->id === $customRequest->designer_profile_id;
        abort_unless($isCustomer || $isDesigner, 404);

        $customRequest->messages()->create(['user_id' => $user->id, 'body' => $request->validated('body')]);
        if ($isCustomer && $request->boolean('request_changes') && $customRequest->status === CustomRequestStatus::QuoteSent) {
            $customRequest->quotes()->where('status', CustomQuoteStatus::Sent)->update(['status' => CustomQuoteStatus::Superseded]);
            $customRequest->update(['status' => CustomRequestStatus::ChangesRequested]);
        }
        $recipient = $isCustomer ? $customRequest->designerProfile->user : $customRequest->user;
        $url = $isCustomer ? route('designer.custom-requests.show', $customRequest) : route('account.custom-requests.show', $customRequest);
        $recipient->notify(new CustomRequestUpdated('New custom request message', "{$user->name} replied on {$customRequest->reference}.", $url));

        return back()->with('status', 'Message sent.');
    }
}
