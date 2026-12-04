<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_carry_protective_headers(): void
    {
        $this->get('http://localhost/')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Content-Security-Policy', "base-uri 'self'; object-src 'none'; frame-ancestors 'self'")
            ->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_https_pages_insist_on_https_and_keep_cookies_secure(): void
    {
        $response = $this->get('https://localhost/');

        $response->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        $this->assertTrue($response->getCookie(config('session.cookie'), false)?->isSecure());
    }

    public function test_sign_up_is_limited_per_address(): void
    {
        foreach (range(1, 10) as $attempt) {
            $this->post(route('register.store'), ['email' => 'not-an-email'])->assertSessionHasErrors();
        }

        $this->post(route('register.store'), ['email' => 'not-an-email'])->assertTooManyRequests();
    }

    public function test_password_reset_emails_are_limited_per_email_address(): void
    {
        foreach (range(1, 3) as $attempt) {
            $this->post(route('password.email'), ['email' => 'amaka@example.com'])->assertRedirect();
        }

        $this->post(route('password.email'), ['email' => 'amaka@example.com'])->assertTooManyRequests();
    }

    #[DataProvider('malformedAddresses')]
    public function test_the_shop_survives_malformed_filters(string $query): void
    {
        $this->get('/?'.$query)->assertOk();
    }

    /** @return array<string, array{string}> */
    public static function malformedAddresses(): array
    {
        return [
            'lists instead of text' => ['q[]=a&category[]=b&type[]=c&size[]=d&color[]=e&sort[]=f&in_stock[]=1'],
            'nested unknown values' => ['unknown[deep][key]=1'],
            'enormous prices' => ['min_price=99999999999999999999&max_price=1e30'],
        ];
    }

    public function test_team_and_account_lists_survive_malformed_filters(): void
    {
        $administrator = User::factory()->administrator()->create();

        $this->actingAs($administrator)->get(route('issues.index', ['status' => ['x']]))->assertOk();
        $this->actingAs($administrator)->get(route('admin.cancellation-requests.index', ['status' => ['x']]))->assertOk();
        $this->actingAs($administrator)->get('/fulfilments/abc/proof')->assertNotFound();
    }

    public function test_a_busy_action_does_not_block_a_different_one(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 11) as $attempt) {
            $response = $this->actingAs($user)->post(route('account.orders.payment.store', 'MISSING'));
        }

        $response->assertTooManyRequests();
        $this->actingAs($user)->post(route('account.orders.payment.verify', 'MISSING'))->assertNotFound();
    }

    public function test_google_sign_in_replaces_the_password_of_an_unverified_account(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'amaka@example.com', 'password' => 'attacker-password']);
        $this->fakeGoogle();

        $this->get(route('auth.google.callback'))->assertRedirect(route('home'));

        $user->refresh();
        $this->assertFalse(Hash::check('attacker-password', $user->password));
        $this->assertTrue($user->hasVerifiedEmail());
        $this->assertAuthenticatedAs($user);
    }

    public function test_google_sign_in_keeps_the_password_of_a_verified_account(): void
    {
        $user = User::factory()->create(['email' => 'amaka@example.com']);
        $this->fakeGoogle();

        $this->get(route('auth.google.callback'));

        $this->assertTrue(Hash::check('password', $user->refresh()->password));
    }

    public function test_google_sign_in_still_asks_for_the_two_factor_code(): void
    {
        $user = User::factory()->withTwoFactor()->create(['email' => 'amaka@example.com']);
        $this->fakeGoogle();

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('two-factor.login'))
            ->assertSessionHas('login.id', $user->id);

        $this->assertGuest();
    }

    private function fakeGoogle(): void
    {
        Socialite::fake('google', GoogleUser::fake(['id' => 'google-123', 'name' => 'Amaka Obi', 'email' => 'amaka@example.com', 'email_verified' => true]));
    }
}
