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
     * Save bank details checked with Paystack. They are verified straight away; administrators are told
     * when the bank name does not match the designer, but nobody has to approve the change.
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

        $nameMatches = $this->names->matches($accountName, $designer->name, $profile->brand_name);

        $account = DB::transaction(function () use ($profile, $designer, $details, $recipientCode, $nameMatches): DesignerPayoutAccount {
            $account = $profile->payoutAccount()->updateOrCreate([], [
                ...$details,
                'name_matches' => $nameMatches,
                'status' => PayoutAccountStatus::Verified,
                'recipient_code' => $recipientCode,
                'verified_automatically' => true,
                'review_note' => null,
                'reviewed_by_user_id' => null,
                'reviewed_at' => null,
            ]);
            $this->audit->record($designer, 'payout_account.verified_automatically', $account, ['bank' => $account->bank_name, 'account' => $account->maskedNumber(), 'account_name' => $account->account_name]);

            return $account;
        });

        $designer->notify(new PayoutAccountReviewed('Your payout details were changed', "Your account is now {$account->bank_name} ending {$account->account_last_four} ({$account->account_name}). If you did not make this change, contact us immediately."));
        $this->finance->queueUnpaid($profile->refresh());

        if (! $nameMatches) {
            User::query()
                ->where('role', UserRole::Administrator)
                ->each(fn (User $administrator) => $administrator->notify(new CustomRequestUpdated('Bank name differs from designer', "{$profile->brand_name} added an account in the name {$account->account_name}. Payouts are not paused; look at it if this seems wrong.", route('admin.payouts.index'))));
        }

        return $account;
    }

    public function verify(DesignerPayoutAccount $account, User $administrator): void
    {
        Gate::forUser($administrator)->authorize('manage-payouts');
        $this->ensurePending($account);

        try {
            $recipientCode = $this->transfers->createRecipient($account);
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

    /**
     * Record that an administrator looked at verified details whose bank name differs and found them fine.
     */
    public function markReviewed(DesignerPayoutAccount $account, User $administrator): void
    {
        Gate::forUser($administrator)->authorize('manage-payouts');

        DB::transaction(function () use ($account, $administrator): void {
            $lockedAccount = DesignerPayoutAccount::query()->lockForUpdate()->findOrFail($account->id);

            if (! $lockedAccount->isVerified() || $lockedAccount->account_number !== $account->account_number) {
                throw ValidationException::withMessages(['account' => 'These details changed. Refresh the page.']);
            }

            $lockedAccount->update(['reviewed_by_user_id' => $administrator->id, 'reviewed_at' => now()]);
            $this->audit->record($administrator, 'payout_account.reviewed', $lockedAccount);
        });
    }

    private function ensurePending(DesignerPayoutAccount $account): void
    {
        if ($account->status !== PayoutAccountStatus::Pending) {
            throw ValidationException::withMessages(['account' => 'These details have already been checked.']);
        }
    }
}
