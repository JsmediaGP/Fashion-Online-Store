<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GoogleAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_google_redirect_is_available_when_configured(): void
    {
        config(['services.google.client_id' => 'client-id']);
        Socialite::fake('google');

        $this->get(route('auth.google.redirect'))->assertRedirect();
    }

    public function test_google_returns_shoppers_to_the_address_they_are_using(): void
    {
        config(['app.url' => 'https://old-share-link.example', 'services.google.client_id' => 'client-id', 'services.google.client_secret' => 'secret']);

        $location = $this->get('http://localhost:8000/auth/google/redirect')->headers->get('Location');

        $this->assertStringContainsString('redirect_uri='.urlencode('http://localhost:8000/auth/google/callback'), (string) $location);
    }

    public function test_google_callback_creates_a_verified_customer(): void
    {
        Socialite::fake('google', GoogleUser::fake([
            'id' => 'google-123',
            'name' => 'Amaka Obi',
            'email' => 'amaka@example.com',
            'avatar' => 'https://example.com/amaka.jpg',
            'email_verified' => true,
        ]));

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('home'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'amaka@example.com',
            'google_id' => 'google-123',
            'role' => UserRole::Customer->value,
            'onboarding_path' => 'customer',
        ]);
        $this->assertNotNull(auth()->user()->email_verified_at);
    }

    public function test_google_email_that_google_has_not_confirmed_is_refused(): void
    {
        $customer = User::factory()->create(['email' => 'amaka@example.com']);
        Socialite::fake('google', GoogleUser::fake(['id' => 'google-123', 'email' => 'amaka@example.com', 'email_verified' => false]));

        $this->get(route('auth.google.callback'))->assertRedirect(route('login'))->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertNull($customer->refresh()->google_id);
    }

    #[DataProvider('teamRoles')]
    public function test_team_accounts_cannot_sign_in_with_google(UserRole $role): void
    {
        $member = User::factory()->create(['email' => 'team@example.com', 'role' => $role]);
        Socialite::fake('google', GoogleUser::fake(['id' => 'google-team', 'email' => 'team@example.com', 'email_verified' => true]));

        $this->get(route('auth.google.callback'))->assertRedirect(route('login'))->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertNull($member->refresh()->google_id);
    }

    /** @return array<string, array{UserRole}> */
    public static function teamRoles(): array
    {
        return ['administrator' => [UserRole::Administrator], 'staff' => [UserRole::Staff]];
    }
}
