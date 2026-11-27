<?php

namespace App\Http\Responses;

use App\Models\User;
use App\Services\AuthenticationRedirector;
use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\VerifyEmailResponse as VerifyEmailResponseContract;

class VerifyEmailResponse implements VerifyEmailResponseContract
{
    public function __construct(private AuthenticationRedirector $redirector) {}

    public function toResponse($request)
    {
        if ($request->wantsJson()) {
            return new JsonResponse('', 204);
        }

        /** @var User $user */
        $user = $request->user();

        return redirect()->to($this->redirector->destination($user).'?verified=1');
    }
}
