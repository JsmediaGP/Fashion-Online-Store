<?php

namespace Database\Factories;

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'role' => UserRole::Customer,
            'status' => AccountStatus::Active,
            'phone' => fake()->phoneNumber(),
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'terms_version' => config('marketplace.policy_version'),
            'terms_accepted_at' => now(),
            'designer_agreement_version' => config('marketplace.designer_agreement_version'),
            'designer_agreement_accepted_at' => now(),
        ];
    }

    public function administrator(): static
    {
        return $this->state(fn () => ['role' => UserRole::Administrator]);
    }

    public function designer(): static
    {
        return $this->state(fn () => ['role' => UserRole::Designer]);
    }

    /**
     * Indicate that the user has not accepted any terms or agreements yet.
     */
    public function withoutLegalAcceptance(): static
    {
        return $this->state(fn () => [
            'terms_version' => null,
            'terms_accepted_at' => null,
            'designer_agreement_version' => null,
            'designer_agreement_accepted_at' => null,
        ]);
    }

    public function suspended(): static
    {
        return $this->state(fn () => ['status' => AccountStatus::Suspended]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Indicate that the model has two-factor authentication configured.
     */
    public function withTwoFactor(): static
    {
        return $this->state(fn (array $attributes) => [
            'two_factor_secret' => encrypt('secret'),
            'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1'])),
            'two_factor_confirmed_at' => now(),
        ]);
    }
}
