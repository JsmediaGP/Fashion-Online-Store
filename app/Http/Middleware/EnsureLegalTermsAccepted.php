<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Send customers and designers to the agreement page when they have not accepted the current terms,
 * for example after signing up with Google or after the terms change.
 */
class EnsureLegalTermsAccepted
{
    /** @var list<string> */
    private const ALLOWED_ROUTES = [
        'legal.*', 'logout', 'policies.*', 'verification.*', 'password.*', 'two-factor.*', 'auth.google.*', 'livewire.*', 'payments.*',
    ];

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User
            || ! $request->isMethod('GET')
            || $request->expectsJson()
            || $request->routeIs(...self::ALLOWED_ROUTES)
            || ! $user->needsLegalAcceptance()) {
            return $next($request);
        }

        redirect()->setIntendedUrl($request->fullUrl());

        return to_route('legal.accept');
    }
}
