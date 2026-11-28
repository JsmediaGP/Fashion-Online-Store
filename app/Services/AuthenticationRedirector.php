<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;

class AuthenticationRedirector
{
    public function destination(User $user): string
    {
        if ($user->role === UserRole::Designer) {
            return route('designer.studio');
        }

        return $this->usesMarketplace($user)
            ? route('home')
            : route('dashboard');
    }

    public function usesMarketplace(User $user): bool
    {
        if ($user->role !== UserRole::Customer || $user->onboarding_path === 'designer') {
            return false;
        }

        return ! $user->designerApplication()->exists();
    }
}
