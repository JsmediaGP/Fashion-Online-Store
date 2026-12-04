<?php

namespace App\Http\Controllers\Auth;

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuthenticationRedirector;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Socialite\AbstractUser;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Socialite;
use Laravel\Socialite\Two\AbstractProvider;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Throwable;

class GoogleAuthController extends Controller
{
    public function redirect(): RedirectResponse
    {
        if (! config('services.google.client_id')) {
            return to_route('register')->with('status', 'Google sign-up is not configured yet. Add the Google OAuth credentials to continue.');
        }

        return $this->google()->redirect();
    }

    public function callback(AuthenticationRedirector $redirector): RedirectResponse
    {
        try {
            $googleUser = $this->google()->user();
        } catch (Throwable $exception) {
            report($exception);

            return to_route('login')->withErrors([
                'email' => 'We could not complete Google sign-in. Please try again.',
            ]);
        }

        $email = Str::lower((string) $googleUser->getEmail());

        if ($email === '') {
            return to_route('login')->withErrors([
                'email' => 'Your Google account did not provide an email address.',
            ]);
        }

        if (! $googleUser instanceof AbstractUser || data_get($googleUser->getRaw(), 'email_verified') !== true) {
            return to_route('login')->withErrors([
                'email' => 'Google has not confirmed this email address yet. Confirm it with Google, or sign in with your password.',
            ]);
        }

        $user = User::query()->where('google_id', $googleUser->getId())->first()
            ?? User::query()->where('email', $email)->first();

        if ($user?->canReviewDesignerApplications()) {
            return to_route('login')->withErrors([
                'email' => 'Asonex team accounts must sign in with their email and password.',
            ]);
        }

        if ($user && $user->status !== AccountStatus::Active) {
            return to_route('login')->withErrors([
                'email' => 'This account is not currently active.',
            ]);
        }

        if ($user && ! $user->hasVerifiedEmail()) {
            $this->discardUnverifiedCredentials($user);
        }

        if ($user) {
            $user->forceFill([
                'google_id' => $user->google_id ?: $googleUser->getId(),
                'avatar_url' => $googleUser->getAvatar(),
                'email_verified_at' => $user->email_verified_at ?: now(),
            ])->save();
        } else {
            $user = User::create([
                'name' => $googleUser->getName() ?: Str::before($email, '@'),
                'email' => $email,
                'google_id' => $googleUser->getId(),
                'avatar_url' => $googleUser->getAvatar(),
                'password' => Str::password(40),
                'email_verified_at' => now(),
                'role' => UserRole::Customer,
                'status' => AccountStatus::Active,
                'onboarding_path' => 'customer',
            ]);
        }

        if ($user->two_factor_confirmed_at !== null) {
            request()->session()->put(['login.id' => $user->getKey(), 'login.remember' => true]);

            return to_route('two-factor.login');
        }

        Auth::login($user, remember: true);
        request()->session()->regenerate();

        return redirect()->to($redirector->destination($user));
    }

    /**
     * Send Google back to the address the shopper is actually using (localhost, the share link or the
     * live domain), so the sign-in session is still there when they return. Google only accepts
     * return addresses registered in its console.
     */
    private function google(): Provider
    {
        $provider = Socialite::driver('google');

        if ($provider instanceof AbstractProvider) {
            $provider->redirectUrl(route('auth.google.callback'));
        }

        return $provider;
    }

    /**
     * Somebody else may have registered this email first, so their password and sessions must not survive.
     */
    private function discardUnverifiedCredentials(User $user): void
    {
        $user->forceFill([
            'password' => Str::password(40),
            'remember_token' => Str::random(60),
        ])->save();

        if (config('session.driver') === 'database') {
            DB::table(config('session.table'))->where('user_id', $user->id)->delete();
        }
    }
}
