<?php

namespace App\Http\Controllers;

use App\Enums\IssueParty;
use App\Enums\IssueRemedy;
use App\Models\OrderIssue;
use App\Models\User;
use App\Services\OrderIssueService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class OrderIssueActionController extends Controller
{
    public function __construct(private OrderIssueService $issues) {}

    public function message(Request $request, OrderIssue $issue): RedirectResponse
    {
        Gate::authorize('view', $issue);
        $data = $request->validate(['body' => ['required', 'string', 'max:2000'], 'internal' => ['sometimes', 'boolean']]);
        $this->issues->addMessage($issue, $this->user($request), $data['body'], (bool) ($data['internal'] ?? false));

        return $this->done($issue, 'Message added.');
    }

    public function respond(Request $request, OrderIssue $issue): RedirectResponse
    {
        Gate::authorize('actAsDesigner', $issue);
        $data = $request->validate([
            'decision' => ['required', Rule::in(['accept', 'dispute'])],
            'note' => ['nullable', 'required_if:decision,dispute', 'string', 'max:2000'],
            'alteration_fee' => ['nullable', 'numeric', 'min:100', 'max:10000000'],
        ]);
        $this->issues->respond($issue, $this->user($request), $data['decision'] === 'accept', (string) ($data['note'] ?? ''), $this->minor($data['alteration_fee'] ?? null));

        return $this->done($issue, 'Your response was sent.');
    }

    public function acceptFee(Request $request, OrderIssue $issue): RedirectResponse
    {
        Gate::authorize('actAsCustomer', $issue);
        $order = $this->issues->acceptFee($issue, $this->user($request));

        return to_route('account.orders.show', $order->order_number)->with('status', 'Your alteration order was created.');
    }

    public function sendReturn(Request $request, OrderIssue $issue): RedirectResponse
    {
        Gate::authorize('actAsCustomer', $issue);
        $data = $request->validate([
            'provider' => ['required', 'string', 'max:120'],
            'tracking' => ['required', 'string', 'max:120'],
            'cost' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'receipt' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ]);
        $this->issues->sendReturn($issue, $this->user($request), [
            'provider' => $data['provider'],
            'tracking' => $data['tracking'],
            'cost_minor' => (int) $this->minor($data['cost'] ?? 0),
        ], $request->file('receipt'));

        return $this->done($issue, 'Return details sent to the designer.');
    }

    public function receiveReturn(Request $request, OrderIssue $issue): RedirectResponse
    {
        Gate::authorize('actAsDesigner', $issue);
        $data = $request->validate([
            'decision' => ['required', Rule::in(['accept', 'contest'])],
            'note' => ['nullable', 'required_if:decision,contest', 'string', 'max:2000'],
            'restock' => ['sometimes', 'boolean'],
        ]);
        $this->issues->receiveReturn($issue, $this->user($request), $data['decision'] === 'accept', (string) ($data['note'] ?? ''), (bool) ($data['restock'] ?? false));

        return $this->done($issue, 'Return updated.');
    }

    public function sendAltered(Request $request, OrderIssue $issue): RedirectResponse
    {
        Gate::authorize('actAsDesigner', $issue);
        $data = $request->validate(['note' => ['required', 'string', 'max:2000']]);
        $this->issues->sendAlteredItem($issue, $this->user($request), $data['note']);

        return $this->done($issue, 'The customer was told that the item is on its way.');
    }

    public function confirmAlteration(Request $request, OrderIssue $issue): RedirectResponse
    {
        Gate::authorize('actAsCustomer', $issue);
        $data = $request->validate([
            'decision' => ['required', Rule::in(['fixed', 'not_fixed'])],
            'note' => ['nullable', 'required_if:decision,not_fixed', 'string', 'max:2000'],
        ]);
        $this->issues->confirmAlteration($issue, $this->user($request), $data['decision'] === 'fixed', (string) ($data['note'] ?? ''));

        return $this->done($issue, 'Thank you for letting us know.');
    }

    public function withdraw(Request $request, OrderIssue $issue): RedirectResponse
    {
        Gate::authorize('actAsCustomer', $issue);
        $this->issues->withdraw($issue, $this->user($request));

        return $this->done($issue, 'Your report was withdrawn.');
    }

    public function decide(Request $request, OrderIssue $issue): RedirectResponse
    {
        Gate::authorize('moderate', $issue);
        $data = $request->validate([
            'outcome' => ['required', Rule::in(['reject', ...array_column(IssueRemedy::cases(), 'value')])],
            'responsible_party' => ['nullable', Rule::enum(IssueParty::class)],
            'requires_return' => ['sometimes', 'boolean'],
            'refund_amount' => ['nullable', 'numeric', 'min:0.01', 'max:100000000'],
            'alteration_fee' => ['nullable', 'numeric', 'min:100', 'max:10000000'],
            'note' => ['required', 'string', 'min:10', 'max:2000'],
        ]);
        $this->issues->decide($issue, $this->user($request), [
            'outcome' => $data['outcome'],
            'responsible_party' => $data['responsible_party'] ?? null,
            'requires_return' => (bool) ($data['requires_return'] ?? false),
            'refund_amount_minor' => $this->minor($data['refund_amount'] ?? null),
            'alteration_fee_minor' => $this->minor($data['alteration_fee'] ?? null),
            'note' => $data['note'],
        ]);

        return $this->done($issue, 'Decision recorded.');
    }

    public function recordRefund(Request $request, OrderIssue $issue): RedirectResponse
    {
        Gate::authorize('record-refunds');
        $data = $request->validate(['refund_reference' => ['required', 'string', 'max:120']]);
        $this->issues->recordRefund($issue, $this->user($request), $data['refund_reference']);

        return $this->done($issue, 'Refund recorded.');
    }

    private function done(OrderIssue $issue, string $message): RedirectResponse
    {
        return to_route('issues.show', $issue)->with('status', $message);
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }

    private function minor(mixed $amount): ?int
    {
        return $amount === null || $amount === '' ? null : (int) round((float) $amount * 100);
    }
}
