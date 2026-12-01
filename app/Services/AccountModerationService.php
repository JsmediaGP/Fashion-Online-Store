<?php

namespace App\Services;

use App\Enums\AccountStatus;
use App\Enums\DesignerProfileStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Notifications\AccountStatusChanged;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AccountModerationService
{
    public function __construct(private AuditLogger $audit) {}

    public function suspend(User $user, User $actor, string $reason): void
    {
        Gate::forUser($actor)->authorize('manage-users');

        if ($user->is($actor)) {
            throw ValidationException::withMessages(['reason' => 'You cannot suspend your own account.']);
        }

        if ($user->role === UserRole::Administrator) {
            throw ValidationException::withMessages(['reason' => 'Administrator accounts cannot be suspended here.']);
        }

        $reason = trim($reason);

        DB::transaction(function () use ($user, $actor, $reason): void {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);

            if ($lockedUser->status !== AccountStatus::Active) {
                throw ValidationException::withMessages(['reason' => 'Only an active account can be suspended.']);
            }

            $lockedUser->forceFill([
                'status' => AccountStatus::Suspended,
                'suspended_at' => now(),
                'suspension_reason' => $reason,
                'remember_token' => Str::random(60),
            ])->save();
            $lockedUser->designerProfile?->update(['status' => DesignerProfileStatus::Suspended]);
            $this->audit->record($actor, 'user.suspended', $lockedUser, ['reason' => $reason]);
        });

        $user->refresh()->notify(new AccountStatusChanged(suspended: true, reason: $reason));
    }

    public function reactivate(User $user, User $actor): void
    {
        Gate::forUser($actor)->authorize('manage-users');

        DB::transaction(function () use ($user, $actor): void {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);

            if ($lockedUser->status !== AccountStatus::Suspended) {
                throw ValidationException::withMessages(['reason' => 'Only a suspended account can be reactivated.']);
            }

            $lockedUser->forceFill([
                'status' => AccountStatus::Active,
                'suspended_at' => null,
                'suspension_reason' => null,
            ])->save();
            $lockedUser->designerProfile?->update(['status' => DesignerProfileStatus::Active]);
            $this->audit->record($actor, 'user.reactivated', $lockedUser);
        });

        $user->refresh()->notify(new AccountStatusChanged(suspended: false));
    }
}
