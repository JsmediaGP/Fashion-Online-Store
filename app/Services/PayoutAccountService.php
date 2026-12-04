<?php

namespace App\Services;

use App\Contracts\BankDirectory;
use App\Contracts\TransferGateway;
use App\Enums\PayoutAccountStatus;
use App\Enums\UserRole;
use App\Exceptions\PaymentGatewayException;
use App\Models\DesignerPayoutAccount;
use App\Models\DesignerProfile;
use App\Models\User;
use App\Notifications\CustomRequestUpdated;
use App\Notifications\PayoutAccountReviewed;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class PayoutAccountService
{
    public function __construct(
        private TransferGateway $transfers,
        private BankDirectory $bankDirectory,
        private AuditLogger $audit,
        private DesignerFinanceService $finance,
        private AccountNameMatcher $names,
    ) {}

    /**
     * Look up the name the bank holds for an account, so the designer can see it before saving.
     */
    public function lookUpAccountName(string $bankCode, string $accountNumber): string
    {
        try {
            return $this->bankDirectory->resolveAccountName($bankCode, $accountNumber);
        } catch (PaymentGatewayException $exception) {
            throw ValidationException::withMessages(['account_number' => $exception->getMessage()]);
        }
    }

    /**
     * Decide whether a bank account name belongs to the designer or their business.
     */
    public function nameMatchesDesigner(string $accountName, DesignerProfile $profile, User $designer): bool
    {
        return $this->names->matches($accountName, $designer->name, $profile->brand_name);
    }

    /**
     * Save bank details checked with Paystack. When the bank name matches the designer or their
     * business the account is verified straight away; otherwise payouts wait for an administrator.
     *
     * @param  array{bank_code: string, account_number: string}  $data
     */
    public function submit(DesignerProfile $profile, User $designer, array $data): DesignerPayoutAccount
    {
        $accountName = $this->lookUpAccountName($data['bank_code'], $data['account_number']);
        $details = [
            'bank_code' => $data['bank_code'],
            'bank_name' => $this->bankDirectory->banks()[$data['bank_code']] ?? $data['bank_code'],
            'account_number' => $data['account_number'],
            'account_last_four' => substr($data['account_number'], -4),
            'account_name' => $accountName,
        ];

        try {
            $recipientCode = $this->transfers->createRecipient(new DesignerPayoutAccount($details));
        } catch (PaymentGatewayException $exception) {
            throw ValidationException::withMessages(['account_number' => $exception->getMessage()]);
        }

        $nameMatches = $this->nameMatchesDesigner($accountName, $profile, $designer);

        $account = DB::transaction(function () use ($profile, $designer, $details, $recipientCode, $nameMatches): DesignerPayoutAccount {
            $account = $profile->payoutAccount()->updateOrCreate([], [
                ...$details,
                'name_matches' => $nameMatches,
                'status' => $nameMatches ? PayoutAccountStatus::Verified : PayoutAccountStatus::Pending,
                'recipient_code' => $recipientCode,
                'verified_automatically' => $nameMatches,
                'review_note' => $nameMatches ? null : 'This account name does not match your name or business, so Asonex will check it before sending payouts.',
                'reviewed_by_user_id' => null,
                'reviewed_at' => null,
            ]);
            $this->audit->record($designer, $nameMatches ? 'payout_account.verified_automatically' : 'payout_account.held_for_name_check', $account, ['bank' => $account->bank_name, 'account' => $account->maskedNumber(), 'account_name' => $account->account_name]);

            return $account;
        });

        $designer->notify(new PayoutAccountReviewed('Your payout details were changed', "Your account is now {$account->bank_name} ending {$account->account_last_four} ({$account->account_name}). If you did not make this change, contact us immediately."));

        if ($nameMatches) {
            $this->finance->queueUnpaid($profile->refresh());

            return $account;
        }

        User::query()
            ->where('role', UserRole::Administrator)
            ->each(fn (User $administrator) => $administrator->notify(new CustomRequestUpdated('Bank name to check', "{$profile->brand_name} added an account in the name {$account->account_name}. Payouts wait until you check it.", route('admin.payouts.index'))));

        return $account;
    }

    public function verify(DesignerPayoutAccount $account, User $administrator): void
    {
        Gate::forUser($administrator)->authorize('manage-payouts');
        $this->ensurePending($account);

        try {
            $recipientCode = $account->recipient_code ?? $this->transfers->createRecipient($account);
        } catch (PaymentGatewayException $exception) {
            throw ValidationException::withMessages(['account' => $exception->getMessage()]);
        }

        DB::transaction(function () use ($account, $administrator, $recipientCode): void {
            $lockedAccount = DesignerPayoutAccount::query()->lockForUpdate()->findOrFail($account->id);
            $this->ensurePending($lockedAccount);

            if ($lockedAccount->account_number !== $account->account_number || $lockedAccount->bank_code !== $account->bank_code) {
                throw ValidationException::withMessages(['account' => 'These details changed while you were checking them.']);
            }

            $lockedAccount->update([
                'status' => PayoutAccountStatus::Verified,
                'recipient_code' => $recipientCode,
                'review_note' => null,
                'reviewed_by_user_id' => $administrator->id,
                'reviewed_at' => now(),
            ]);
            $this->audit->record($administrator, 'payout_account.verified', $lockedAccount, ['bank' => $lockedAccount->bank_name, 'account' => $lockedAccount->maskedNumber()]);
        });

        $this->finance->queueUnpaid($account->designerProfile);
        $account->designerProfile->user?->notify(new PayoutAccountReviewed('Your payout details are verified', 'Asonex can now send your earnings to your bank.'));
    }

    public function reject(DesignerPayoutAccount $account, User $administrator, string $note): void
    {
        Gate::forUser($administrator)->authorize('manage-payouts');

        DB::transaction(function () use ($account, $administrator, $note): void {
            $lockedAccount = DesignerPayoutAccount::query()->lockForUpdate()->findOrFail($account->id);

            if ($lockedAccount->reviewed_at !== null) {
                throw ValidationException::withMessages(['account' => 'These details have already been checked.']);
            }

            $lockedAccount->update([
                'status' => PayoutAccountStatus::Rejected,
                'review_note' => trim($note),
                'reviewed_by_user_id' => $administrator->id,
                'reviewed_at' => now(),
            ]);
            $this->audit->record($administrator, 'payout_account.rejected', $lockedAccount, ['note' => trim($note)]);
        });

        $account->designerProfile->user?->notify(new PayoutAccountReviewed('Your payout details need changes', trim($note)));
    }

    private function ensurePending(DesignerPayoutAccount $account): void
    {
        if ($account->status !== PayoutAccountStatus::Pending) {
            throw ValidationException::withMessages(['account' => 'These details have already been checked.']);
        }
    }
}
