<?php

use App\Enums\PayoutAccountStatus;
use App\Enums\TransferStatus;
use App\Models\DesignerPayout;
use App\Models\DesignerPayoutAccount;
use App\Models\DesignerProfile;
use App\Models\Order;
use App\Enums\PaymentStatus;
use App\Services\DesignerFinanceService;
use App\Services\PayoutAccountService;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Payouts')] class extends Component {
    use WithPagination;

    #[Url]
    public string $status = 'pending_approval';

    #[Locked]
    public ?string $rejecting = null;

    #[Locked]
    public ?int $rejectingId = null;

    public string $reason = '';

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function approve(int $payoutId, DesignerFinanceService $finance): void
    {
        $payout = $finance->approve(DesignerPayout::query()->findOrFail($payoutId), Auth::user());
        $isFailed = $payout->status === TransferStatus::Failed;
        Flux::toast(variant: $isFailed ? 'danger' : 'success', text: $payout->formattedAmount().': '.$payout->status->label());
    }

    public function check(int $payoutId, DesignerFinanceService $finance): void
    {
        $payout = $finance->check(DesignerPayout::query()->findOrFail($payoutId));
        Flux::toast(text: $payout->formattedAmount().': '.$payout->status->label());
    }

    public function verifyAccount(int $accountId, PayoutAccountService $accounts): void
    {
        $accounts->verify(DesignerPayoutAccount::query()->findOrFail($accountId), Auth::user());
        Flux::toast(variant: 'success', text: 'Payout details verified.');
    }

    public function confirmIdentity(int $accountId, PayoutAccountService $accounts): void
    {
        $accounts->confirmIdentity(DesignerPayoutAccount::query()->findOrFail($accountId), Auth::user());
        Flux::toast(variant: 'success', text: 'Identity confirmed.');
    }

    public function queueUnpaid(int $profileId, DesignerFinanceService $finance): void
    {
        $count = $finance->queueUnpaid(DesignerProfile::query()->findOrFail($profileId));
        Flux::toast(text: $count === 0 ? 'Nothing could be queued.' : "{$count} ".str('payout')->plural($count).' queued for approval.');
    }

    public function confirmRejection(string $type, int $id): void
    {
        abort_unless(in_array($type, ['payout', 'account'], true), 404);
        $this->rejecting = $type;
        $this->rejectingId = $id;
        $this->reset('reason');
        $this->resetValidation();
        Flux::modal('reject-payout')->show();
    }

    public function reject(DesignerFinanceService $finance, PayoutAccountService $accounts): void
    {
        $this->validate(['reason' => ['required', 'string', 'min:10', 'max:1000']]);

        if ($this->rejecting === 'account') {
            $accounts->reject(DesignerPayoutAccount::query()->findOrFail($this->rejectingId), Auth::user(), $this->reason);
        } else {
            $finance->reject(DesignerPayout::query()->findOrFail($this->rejectingId), Auth::user(), $this->reason);
        }

        $this->reset('rejecting', 'rejectingId', 'reason');
        Flux::modal('reject-payout')->close();
        Flux::toast(text: 'The designer was told the reason.');
    }

    /** @return Collection<int, DesignerPayoutAccount> */
    public function pendingAccounts(): Collection
    {
        return DesignerPayoutAccount::query()
            ->with('designerProfile.user')
            ->whereNot('status', PayoutAccountStatus::Rejected)
            ->whereNull('identity_verified_at')
            ->oldest('updated_at')
            ->get();
    }

    /** @return Collection<int, DesignerProfile> */
    public function balances(): Collection
    {
        return DesignerProfile::query()
            ->whereHas('ledgerEntries')
            ->withSum('ledgerEntries as balance_minor', 'amount_minor')
            ->withSum(['payouts as paid_minor' => fn ($query) => $query->where('status', TransferStatus::Paid)], 'amount_minor')
            ->orderBy('brand_name')
            ->get();
    }

    /** @return array<string, int> */
    public function totals(): array
    {
        return [
            'fees' => (int) Order::query()->where('payment_status', PaymentStatus::Paid)->sum('platform_fee_minor'),
            'pending' => (int) DesignerPayout::query()->where('status', TransferStatus::PendingApproval)->sum('amount_minor'),
            'processing' => (int) DesignerPayout::query()->where('status', TransferStatus::Processing)->sum('amount_minor'),
            'paid' => (int) DesignerPayout::query()->where('status', TransferStatus::Paid)->sum('amount_minor'),
        ];
    }

    public function payouts(): LengthAwarePaginator
    {
        return DesignerPayout::query()
            ->with(['designerProfile.payoutAccount', 'designerOrder:id,reference', 'approvedBy:id,name'])
            ->when(TransferStatus::tryFrom($this->status), fn ($query, TransferStatus $status) => $query->where('status', $status))
            ->latest('id')
            ->paginate(20);
    }
}; ?>

@php
    $accounts = $this->pendingAccounts();
    $balances = $this->balances();
    $totals = $this->totals();
    $payouts = $this->payouts();
@endphp

<div class="designer-page">
    <header class="designer-page-header">
        <p class="designer-eyebrow">Finance</p>
        <h1 class="designer-page-title">Payouts</h1>
        <p class="designer-page-copy">Check bank details, approve payments and see what every designer is owed.</p>
    </header>

    @if (config('marketplace.transfer_driver') !== 'paystack')<div class="designer-notice">Transfers are simulated. Approving a payout updates the records but moves no real money.</div>@endif
    @if ($errors->any())<div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-800 dark:border-red-900 dark:bg-red-950/40 dark:text-red-200">{{ $errors->first() }}</div>@endif

    <div class="grid gap-4 min-[480px]:grid-cols-2 2xl:grid-cols-4">
        @foreach ([['Waiting for approval', 'pending'], ['Being sent', 'processing'], ['Paid to designers', 'paid'], ['Platform fees collected', 'fees']] as [$label, $key])
            <div class="designer-stat-card"><p class="text-sm font-semibold text-zinc-500 dark:text-zinc-400">{{ $label }}</p><p class="mt-1 font-display text-xl font-semibold text-asonex-charcoal sm:text-2xl dark:text-white">₦{{ number_format($totals[$key] / 100, 2) }}</p></div>
        @endforeach
    </div>

    @if ($accounts->isNotEmpty())
        <section class="designer-panel overflow-hidden">
            <div class="designer-panel-header"><h2 class="designer-section-title">Payout details to check</h2></div>
            <div class="divide-y divide-asonex-gold/15">
                @foreach ($accounts as $account)
                    <div wire:key="account-{{ $account->id }}" class="flex flex-col gap-4 p-5 sm:p-6 xl:flex-row xl:items-center xl:justify-between">
                        <div class="min-w-0 text-sm"><h3 class="font-semibold text-asonex-charcoal dark:text-white">{{ $account->designerProfile->brand_name }} · {{ $account->designerProfile->user?->name }}</h3><p class="mt-1 text-zinc-600 dark:text-zinc-300">{{ $account->bank_name }} · {{ $account->account_number }} · {{ $account->account_name }}</p><p class="mt-1 font-semibold {{ $account->isVerified() ? 'text-emerald-700 dark:text-emerald-300' : 'text-amber-800 dark:text-amber-300' }}">{{ $account->isVerified() ? 'Bank details verified automatically. Check the ID.' : 'The bank name needs your check.' }}</p><a href="{{ route('payout-accounts.document', $account) }}" class="inline-flex min-h-11 items-center gap-1.5 font-bold text-asonex-emerald dark:text-asonex-gold"><flux:icon.arrow-down-tray class="size-4" /> {{ $account->identity_document->label() }}</a></div>
                        <div class="flex shrink-0 flex-wrap gap-2"><button type="button" wire:click="confirmRejection('account', {{ $account->id }})" class="designer-button-danger">Needs changes</button>@if ($account->isVerified())<button type="button" wire:click="confirmIdentity({{ $account->id }})" wire:confirm="Have you checked that the document matches {{ $account->account_name }}?" wire:loading.attr="disabled" class="designer-button">Confirm ID</button>@else<button type="button" wire:click="verifyAccount({{ $account->id }})" wire:confirm="Have you checked that the name matches the identity document?" wire:loading.attr="disabled" class="designer-button">Verify</button>@endif</div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <section class="designer-panel overflow-hidden">
        <div class="designer-panel-header"><h2 class="designer-section-title">Payouts</h2><flux:select wire:model.live="status" aria-label="Filter payouts" class="sm:!w-56"><flux:select.option value="">All payouts</flux:select.option>@foreach (TransferStatus::cases() as $option)<flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>@endforeach</flux:select></div>
        <div class="divide-y divide-asonex-gold/15">
            @forelse ($payouts as $payout)
                <div wire:key="payout-{{ $payout->id }}" class="flex flex-col gap-4 p-5 sm:p-6 xl:flex-row xl:items-center xl:justify-between">
                    <div class="min-w-0 text-sm">
                        <div class="flex flex-wrap items-center gap-2"><h3 class="font-semibold text-asonex-charcoal dark:text-white">{{ $payout->designerProfile->brand_name }}</h3><span @class(['rounded-full px-2.5 py-1 text-xs font-bold', 'bg-emerald-100 text-emerald-800' => $payout->status === TransferStatus::Paid, 'bg-red-100 text-red-800' => in_array($payout->status, [TransferStatus::Failed, TransferStatus::Rejected, TransferStatus::Reversed], true), 'bg-amber-100 text-amber-900' => in_array($payout->status, [TransferStatus::PendingApproval, TransferStatus::Processing], true)])>{{ $payout->status->label() }}</span></div>
                        <p class="mt-1 text-zinc-600 dark:text-zinc-300">{{ $payout->kind->label() }} payment · {{ $payout->designerOrder->reference }}</p>
                        <p class="mt-1 text-zinc-500 dark:text-zinc-400">@if ($payout->account_last_four){{ $payout->bank_name }} ending {{ $payout->account_last_four }}@elseif ($payout->designerProfile->payoutAccount?->isVerified()){{ $payout->designerProfile->payoutAccount->bank_name }} {{ $payout->designerProfile->payoutAccount->maskedNumber() }}@else Payout details not verified @endif · {{ $payout->reference }}@if ($payout->approvedBy) · Approved by {{ $payout->approvedBy->name }}@endif</p>
                        @if ($payout->note)<p class="mt-1 text-zinc-500 dark:text-zinc-400">{{ $payout->note }}</p>@endif
                    </div>
                    <div class="flex shrink-0 flex-wrap items-center gap-2 sm:justify-end"><p class="me-2 font-display text-xl font-semibold text-asonex-charcoal dark:text-white">{{ $payout->formattedAmount() }}</p>
                        @if ($payout->status === TransferStatus::PendingApproval)
                            <button type="button" wire:click="confirmRejection('payout', {{ $payout->id }})" class="designer-button-danger">Do not pay</button>
                            <button type="button" wire:click="approve({{ $payout->id }})" wire:confirm="Send {{ $payout->formattedAmount() }} to {{ $payout->designerProfile->brand_name }}?" wire:loading.attr="disabled" class="designer-button">Approve</button>
                        @elseif ($payout->status === TransferStatus::Processing)
                            <button type="button" wire:click="check({{ $payout->id }})" wire:loading.attr="disabled" class="designer-button-outline">Check status</button>
                        @endif
                    </div>
                </div>
            @empty
                <p class="px-6 py-12 text-center text-sm text-zinc-500 dark:text-zinc-400">No payouts match this filter.</p>
            @endforelse
        </div>
        @if ($payouts->hasPages())<div class="border-t border-asonex-gold/15 p-5">{{ $payouts->links() }}</div>@endif
    </section>

    @if ($balances->isNotEmpty())
        <section class="designer-panel overflow-hidden">
            <div class="designer-panel-header"><h2 class="designer-section-title">Designer balances</h2></div>
            <div class="divide-y divide-asonex-gold/15">
                @foreach ($balances as $profile)
                    <div wire:key="balance-{{ $profile->id }}" class="grid gap-3 px-5 py-4 text-sm md:grid-cols-[minmax(0,1fr)_auto_auto_auto] md:items-center md:gap-6 sm:px-6">
                        <p class="font-semibold text-asonex-charcoal dark:text-white">{{ $profile->brand_name }}</p>
                        <p class="sm:text-right"><span class="text-zinc-500 dark:text-zinc-400">Paid</span> <strong>₦{{ number_format((int) $profile->paid_minor / 100, 2) }}</strong></p>
                        <p class="sm:text-right"><span class="text-zinc-500 dark:text-zinc-400">{{ $profile->balance_minor < 0 ? 'Owes' : 'Unpaid' }}</span> <strong @class(['text-red-700 dark:text-red-300' => $profile->balance_minor < 0])>₦{{ number_format(abs((int) $profile->balance_minor) / 100, 2) }}</strong></p>
                        <div class="sm:text-right">@if ($profile->balance_minor > 0)<button type="button" wire:click="queueUnpaid({{ $profile->id }})" wire:loading.attr="disabled" class="designer-button-outline">Queue payout</button>@endif</div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <flux:modal name="reject-payout" class="!min-w-0 w-[calc(100%-2rem)] max-w-lg">
        <form wire:submit="reject" class="space-y-5">
            <div><h2 class="designer-section-title">{{ $rejecting === 'account' ? 'Ask for changes' : 'Do not pay' }}</h2><p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">The designer will see this reason.</p></div>
            <flux:textarea wire:model="reason" label="Reason" rows="4" maxlength="1000" required />
            <div class="flex justify-end gap-3"><flux:modal.close><button type="button" class="designer-button-outline">Cancel</button></flux:modal.close><button type="submit" wire:loading.attr="disabled" class="designer-button-danger">Confirm</button></div>
        </form>
    </flux:modal>
</div>
