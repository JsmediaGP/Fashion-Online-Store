<?php

namespace App\Console\Commands;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

#[Signature('asonex:create-admin {--staff : Create a staff account instead of a full administrator}')]
#[Description('Create the first administrator (or a staff member) on a new server. The password is typed in hidden and never saved in shell history.')]
class CreateAdministrator extends Command
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $role = $this->option('staff') ? UserRole::Staff : UserRole::Administrator;
        $input = [
            'name' => trim((string) $this->ask('Full name')),
            'email' => Str::lower(trim((string) $this->ask('Email address'))),
            'password' => (string) $this->secret('Password'),
            'password_confirmation' => (string) $this->secret('Type the password again'),
        ];

        $validator = Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        $user = User::query()->create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => $input['password'],
            'role' => $role,
            'status' => AccountStatus::Active,
            'email_verified_at' => now(),
        ]);

        $this->components->info("{$role->label()} account created for {$user->email}. Sign in, then turn on two-factor authentication under Settings.");

        return self::SUCCESS;
    }
}
