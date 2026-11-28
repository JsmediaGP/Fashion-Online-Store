<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\AuthenticationRedirector;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, AuthenticationRedirector $redirector): View|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->role === UserRole::Designer) {
            return to_route('designer.studio');
        }

        if ($redirector->usesMarketplace($user)) {
            return to_route('home');
        }

        return view('dashboard');
    }
}
