<?php

namespace App\Http\Controllers;

use App\Enums\RefundStatus;
use App\Models\OrderCancellationRequest;
use App\Models\OrderIssue;
use App\Models\Refund;
use App\Models\User;
use App\Services\RefundService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AdminRefundController extends Controller
{
    public function __construct(private RefundService $refunds) {}

    public function cancellation(Request $request, OrderCancellationRequest $cancellationRequest): RedirectResponse
    {
        return $this->respond($this->refunds->send($cancellationRequest, $this->user($request)));
    }

    public function issue(Request $request, OrderIssue $issue): RedirectResponse
    {
        return $this->respond($this->refunds->send($issue, $this->user($request)));
    }

    public function check(Refund $refund): RedirectResponse
    {
        return $this->respond($this->refunds->check($refund));
    }

    private function respond(Refund $refund): RedirectResponse
    {
        $amount = '₦'.number_format($refund->amount_minor / 100, 2);
        $transfer = $refund->bank_transfer_minor > 0 ? ' Send the remaining ₦'.number_format($refund->bank_transfer_minor / 100, 2).' by bank transfer.' : '';

        return match ($refund->status) {
            RefundStatus::Completed => back()->with('status', "{$amount} was refunded.{$transfer}"),
            RefundStatus::Processing => back()->with('status', "{$amount} is being refunded. {$refund->note}"),
            RefundStatus::Failed => back()->withErrors(['refund' => "The refund failed. {$refund->note}"]),
        };
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
