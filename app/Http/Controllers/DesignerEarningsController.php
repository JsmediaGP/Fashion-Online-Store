<?php

namespace App\Http\Controllers;

use App\Enums\PaymentStatus;
use App\Models\User;
use App\Services\DesignerFinanceService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DesignerEarningsController extends Controller
{
    public function __invoke(Request $request, DesignerFinanceService $finance): View
    {
        /** @var User $user */
        $user = $request->user();
        $profile = $user->designerProfile()->with('payoutAccount')->firstOrFail();

        return view('designer.earnings', [
            'profile' => $profile,
            'summary' => $finance->summary($profile),
            'orders' => $profile->orders()
                ->with(['order:id,order_number,payment_status', 'payouts'])
                ->whereHas('order', fn ($query) => $query->whereIn('payment_status', [PaymentStatus::Paid, PaymentStatus::Refunded]))
                ->latest('id')
                ->paginate(10, pageName: 'orders'),
            'entries' => $profile->ledgerEntries()->latest('id')->paginate(15, pageName: 'statement'),
        ]);
    }
}
