<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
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

    public function test_google_callback_creates_a_verified_customer(): void
    {
        Socialite::fake('google', GoogleUser::fake([
            'id' => 'google-123',
            'name' => 'Amaka Obi',
            'email' => 'amaka@example.com',
            'avatar' => 'https://example.com/amaka.jpg',
        ]));

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'amaka@example.com',
            'google_id' => 'google-123',
            'role' => UserRole::Customer->value,
            'onboarding_path' => 'customer',
        ]);
        $this->assertNotNull(auth()->user()->email_verified_at);
    }
}
