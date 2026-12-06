<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Enums\UserRole;
use App\Models\User;
use App\Services\LegalAcceptance;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
            'onboarding_path' => ['nullable', 'in:customer,designer'],
            'terms' => ['accepted'],
        ], ['terms.accepted' => 'Tick the box to agree to the terms and privacy policy.'])->validate();

        $user = User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => $input['password'],
            'role' => UserRole::Customer,
            'onboarding_path' => $input['onboarding_path'] ?? 'customer',
        ]);
        app(LegalAcceptance::class)->acceptTerms($user);

        return $user;
    }
}
