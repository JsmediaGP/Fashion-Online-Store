<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Features;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('home', absolute: false));

        $this->assertAuthenticated();
    }

    public function test_suspended_users_cannot_log_in_with_the_correct_password(): void
    {
        $user = User::factory()->suspended()->create();

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors(['email' => 'This account is not currently active.']);
        $this->assertGuest();
    }

    public function test_suspending_a_user_ends_their_existing_session(): void
    {
        $user = User::factory()->suspended()->create();

        $response = $this->actingAs($user)->get(route('account.overview'));

        $response
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'This account is not currently active.']);
        $this->assertGuest();
    }

    public function test_designers_are_sent_to_their_management_workspace_after_login(): void
    {
        $designer = User::factory()->designer()->create();

        $this->post(route('login.store'), [
            'email' => $designer->email,
            'password' => 'password',
        ])->assertRedirect(route('designer.studio', absolute: false));

        $this->assertAuthenticatedAs($designer);
    }

    public function test_customer_cannot_open_the_internal_dashboard(): void
    {
        $customer = User::factory()->create(['role' => UserRole::Customer]);

        $this->actingAs($customer)
            ->get(route('dashboard'))
            ->assertRedirect(route('home'));
    }

    public function test_designer_is_redirected_from_the_internal_dashboard_to_their_studio(): void
    {
        $designer = User::factory()->designer()->create();

        $this->actingAs($designer)
            ->get(route('dashboard'))
            ->assertRedirect(route('designer.studio'));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrorsIn('email');

        $this->assertGuest();
    }

    public function test_users_with_two_factor_enabled_are_redirected_to_two_factor_challenge(): void
    {
        $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

        Features::twoFactorAuthentication([
            'confirm' => true,
            'confirmPassword' => true,
        ]);

        $user = User::factory()->withTwoFactor()->create();

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('two-factor.login'));
        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('logout'));

        $response->assertRedirect(route('home'));

        $this->assertGuest();
    }
}
