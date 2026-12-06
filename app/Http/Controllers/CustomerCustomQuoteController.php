<?php

namespace App\Http\Controllers;

use App\Enums\CustomQuoteStatus;
use App\Enums\CustomRequestStatus;
use App\Models\CustomQuote;
use App\Models\CustomRequest;
use App\Models\User;
use App\Services\CustomQuoteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CustomerCustomQuoteController extends Controller
{
    public function accept(Request $request, CustomRequest $customRequest, CustomQuote $customQuote, CustomQuoteService $service): RedirectResponse
    {
        $request->validate(['accept_terms' => ['accepted']], ['accept_terms.accepted' => 'Tick the box to agree to the terms and returns policy.']);

        /** @var User $user */
        $user = $request->user();
        $order = $service->accept($customRequest, $customQuote, $user);

        return to_route('account.orders.show', $order->order_number)->with('status', $order->status->value === 'awaiting_delivery_quote' ? 'Quote accepted. The designer will now price delivery.' : 'Quote accepted. Complete payment to begin production.');
    }

    public function decline(Request $request, CustomRequest $customRequest, CustomQuote $customQuote): RedirectResponse
    {
        abort_unless($customRequest->user_id === $request->user()->id && $customQuote->custom_request_id === $customRequest->id, 404);
        abort_unless($customQuote->status === CustomQuoteStatus::Sent, 422);
        $customQuote->update(['status' => CustomQuoteStatus::Declined]);
        $customRequest->update(['status' => CustomRequestStatus::Cancelled]);

        return back()->with('status', 'Quote declined.');
    }
}
