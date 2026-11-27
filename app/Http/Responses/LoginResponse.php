<?php

namespace App\Http\Responses;

use App\Models\User;
use App\Services\AuthenticationRedirector;
use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse as TwoFactorLoginResponseContract;

class LoginResponse implements LoginResponseContract, TwoFactorLoginResponseContract
{
    public function __construct(private AuthenticationRedirector $redirector) {}

    public function toResponse($request)
    {
        if ($request->wantsJson()) {
            return new JsonResponse('', 204);
        }

        /** @var User $user */
        $user = $request->user();

        return redirect()->to($this->redirector->destination($user));
    }
}
