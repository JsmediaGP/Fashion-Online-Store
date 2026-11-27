<?php

namespace App\Http\Controllers\Auth;

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuthenticationRedirector;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Throwable;

class GoogleAuthController extends Controller
{
    public function redirect(): RedirectResponse
    {
        if (! config('services.google.client_id')) {
            return to_route('register')->with('status', 'Google sign-up is not configured yet. Add the Google OAuth credentials to continue.');
        }

        return Socialite::driver('google')->redirect();
    }

    public function callback(AuthenticationRedirector $redirector): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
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

        $user = User::query()
            ->where('google_id', $googleUser->getId())
            ->orWhere('email', $email)
            ->first();

        if ($user && $user->status !== AccountStatus::Active) {
            return to_route('login')->withErrors([
                'email' => 'This account is not currently active.',
            ]);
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

        Auth::login($user, remember: true);
        request()->session()->regenerate();

        return redirect()->to($redirector->destination($user));
    }
}
