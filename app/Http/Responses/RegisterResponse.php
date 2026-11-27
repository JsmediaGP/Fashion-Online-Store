<?php

namespace App\Http\Responses;

use App\Models\User;
use App\Services\AuthenticationRedirector;
use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\RegisterResponse as RegisterResponseContract;

class RegisterResponse implements RegisterResponseContract
{
    public function __construct(private AuthenticationRedirector $redirector) {}

    public function toResponse($request)
    {
        if ($request->wantsJson()) {
            return new JsonResponse('', 201);
        }

        /** @var User $user */
        $user = $request->user();

        return redirect()->to($this->redirector->destination($user));
    }
}
