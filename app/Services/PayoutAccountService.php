<?php

namespace App\Services;

use App\Contracts\TransferGateway;
use App\Enums\PayoutAccountStatus;
use App\Enums\UserRole;
use App\Exceptions\PaymentGatewayException;
use App\Models\DesignerPayoutAccount;
use App\Models\DesignerProfile;
use App\Models\User;
use App\Notifications\CustomRequestUpdated;
use App\Notifications\PayoutAccountReviewed;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class PayoutAccountService
{
    public function __construct(
        private TransferGateway $transfers,
        private AuditLogger $audit,
        private DesignerFinanceService $finance,
        private AccountNameMatcher $names,
    ) {}

    /** @param array{bank_code: string, account_number: string, account_name: string, identity_document: string} $data */
    public function submit(DesignerProfile $profile, User $designer, array $data, UploadedFile $document): DesignerPayoutAccount
    {
        try {
            $resolvedName = $this->transfers->resolveAccountName($data['bank_code'], $data['account_number'], $data['account_name']);
        } catch (PaymentGatewayException $exception) {
            throw ValidationException::withMessages(['account_number' => $exception->getMessage()]);
        }

        $path = $document->store("payout-accounts/{$profile->id}", 'local');

        if (! is_string($path)) {
            throw ValidationException::withMessages(['document' => 'The document could not be stored. Please try again.']);
        }

        $previousPath = $profile->payoutAccount?->document_path;

        try {
            $account = DB::transaction(function () use ($profile, $designer, $data, $document, $path, $resolvedName): DesignerPayoutAccount {
                $account = $profile->payoutAccount()->updateOrCreate([], [
                    'bank_code' => $data['bank_code'],
                    'bank_name' => (string) config("marketplace.banks.{$data['bank_code']}"),
                    'account_number' => $data['account_number'],
                    'account_last_four' => substr($data['account_number'], -4),
                    'account_name' => $resolvedName,
                    'identity_document' => $data['identity_document'],
                    'document_path' => $path,
                    'document_original_name' => basename(Str::ascii($document->getClientOriginalName())),
                    'document_mime' => $document->getMimeType() ?: 'application/octet-stream',
                    'status' => PayoutAccountStatus::Pending,
                    'review_note' => null,
                    'recipient_code' => null,
                    'reviewed_by_user_id' => null,
                    'reviewed_at' => null,
                    'identity_verified_at' => null,
                    'verified_automatically' => false,
                ]);
                $this->audit->record($designer, 'payout_account.submitted', $account, ['bank' => $account->bank_name, 'account' => $account->maskedNumber()]);

                return $account;
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);

            throw $exception;
        }

        if ($previousPath !== null) {
            Storage::disk('local')->delete($previousPath);
        }

        $designer->notify(new PayoutAccountReviewed('Your payout details were changed', "Your account is now {$account->bank_name} ending {$account->account_last_four}. If you did not make this change, contact us immediately."));
        $this->verifyAutomatically($account, $designer, $profile);
        User::query()
            ->where('role', UserRole::Administrator)
            ->each(fn (User $administrator) => $administrator->notify(new CustomRequestUpdated('Payout details to check', "{$profile->brand_name} submitted payout details.", route('admin.payouts.index'))));

        return $account->refresh();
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
                'identity_verified_at' => now(),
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

            if ($lockedAccount->isIdentityVerified()) {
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
     * Confirm the identity document of an account whose bank details were verified automatically.
     */
    public function confirmIdentity(DesignerPayoutAccount $account, User $administrator): void
    {
        Gate::forUser($administrator)->authorize('manage-payouts');

        DB::transaction(function () use ($account, $administrator): void {
            $lockedAccount = DesignerPayoutAccount::query()->lockForUpdate()->findOrFail($account->id);

            if (! $lockedAccount->isVerified() || $lockedAccount->identity_verified_at !== null || $lockedAccount->document_path !== $account->document_path) {
                throw ValidationException::withMessages(['account' => 'This identity document can no longer be confirmed. Refresh the page.']);
            }

            $lockedAccount->update(['identity_verified_at' => now(), 'reviewed_by_user_id' => $administrator->id, 'reviewed_at' => now()]);
            $this->audit->record($administrator, 'payout_account.identity_verified', $lockedAccount);
        });

        $account->designerProfile->user?->notify(new PayoutAccountReviewed('Your identity is verified', 'You can now receive upfront payments for custom orders.'));
    }

    /**
     * Verify bank details straight away when the bank's name clearly matches the designer.
     */
    private function verifyAutomatically(DesignerPayoutAccount $account, User $designer, DesignerProfile $profile): void
    {
        if (! $this->names->matches($account->account_name, $designer->name, $profile->brand_name)) {
            $account->update(['review_note' => 'The bank account name does not match your name or brand, so we are checking it.']);

            return;
        }

        try {
            $recipientCode = $this->transfers->createRecipient($account);
        } catch (PaymentGatewayException $exception) {
            report($exception);

            return;
        }

        $isVerified = DB::transaction(function () use ($account, $recipientCode): bool {
            $lockedAccount = DesignerPayoutAccount::query()->lockForUpdate()->findOrFail($account->id);

            if ($lockedAccount->status !== PayoutAccountStatus::Pending || $lockedAccount->account_number !== $account->account_number || $lockedAccount->bank_code !== $account->bank_code) {
                return false;
            }

            $lockedAccount->update(['status' => PayoutAccountStatus::Verified, 'recipient_code' => $recipientCode, 'verified_automatically' => true]);
            $this->audit->record(null, 'payout_account.verified_automatically', $lockedAccount, ['bank' => $lockedAccount->bank_name, 'account' => $lockedAccount->maskedNumber(), 'account_name' => $lockedAccount->account_name]);

            return true;
        });

        if ($isVerified) {
            $this->finance->queueUnpaid($profile->refresh());
            $designer->notify(new PayoutAccountReviewed('Your bank details are verified', 'Asonex can now send your earnings to your bank.'));
        }
    }

    private function ensurePending(DesignerPayoutAccount $account): void
    {
        if ($account->status !== PayoutAccountStatus::Pending) {
            throw ValidationException::withMessages(['account' => 'These details have already been checked.']);
        }
    }
}
