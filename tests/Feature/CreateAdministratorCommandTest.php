<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateAdministratorCommandTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'Correct-Horse-42!';

    public function test_creates_a_verified_administrator_from_typed_answers(): void
    {
        $this->artisan('asonex:create-admin')
            ->expectsQuestion('Full name', 'Ada Founder')
            ->expectsQuestion('Email address', ' Ada@Asonex.NG ')
            ->expectsQuestion('Password', self::PASSWORD)
            ->expectsQuestion('Type the password again', self::PASSWORD)
            ->assertSuccessful();

        $administrator = User::query()->sole();

        $this->assertSame('ada@asonex.ng', $administrator->email);
        $this->assertSame(UserRole::Administrator, $administrator->role);
        $this->assertSame(AccountStatus::Active, $administrator->status);
        $this->assertNotNull($administrator->email_verified_at);
        $this->assertTrue(Hash::check(self::PASSWORD, $administrator->password));
    }

    public function test_staff_option_creates_a_staff_account(): void
    {
        $this->artisan('asonex:create-admin', ['--staff' => true])
            ->expectsQuestion('Full name', 'Tola Support')
            ->expectsQuestion('Email address', 'tola@asonex.ng')
            ->expectsQuestion('Password', self::PASSWORD)
            ->expectsQuestion('Type the password again', self::PASSWORD)
            ->assertSuccessful();

        $this->assertSame(UserRole::Staff, User::query()->sole()->role);
    }

    public function test_refuses_mismatched_passwords_and_emails_already_in_use(): void
    {
        $this->artisan('asonex:create-admin')
            ->expectsQuestion('Full name', 'Ada Founder')
            ->expectsQuestion('Email address', 'ada@asonex.ng')
            ->expectsQuestion('Password', self::PASSWORD)
            ->expectsQuestion('Type the password again', 'something-else')
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);

        User::factory()->create(['email' => 'ada@asonex.ng']);

        $this->artisan('asonex:create-admin')
            ->expectsQuestion('Full name', 'Ada Founder')
            ->expectsQuestion('Email address', 'ada@asonex.ng')
            ->expectsQuestion('Password', self::PASSWORD)
            ->expectsQuestion('Type the password again', self::PASSWORD)
            ->assertFailed();

        $this->assertSame(0, User::query()->where('role', UserRole::Administrator)->count());
    }

    public function test_live_site_requires_a_strong_password(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');

        $this->artisan('asonex:create-admin')
            ->expectsQuestion('Full name', 'Ada Founder')
            ->expectsQuestion('Email address', 'ada@asonex.ng')
            ->expectsQuestion('Password', 'password1')
            ->expectsQuestion('Type the password again', 'password1')
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }
}
