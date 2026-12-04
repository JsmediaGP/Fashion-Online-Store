<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Symfony\Component\HttpFoundation\Response;

class ThrottleAccountForms
{
    /**
     * Sign-up and password reset forms that would otherwise accept unlimited attempts.
     *
     * @var array<string, string>
     */
    private const LIMITERS = [
        'register.store' => 'registrations',
        'password.email' => 'password-reset-emails',
        'password.update' => 'password-resets',
    ];

    public function __construct(private ThrottleRequests $throttle) {}

    /**
     * Stop scripts from creating accounts in bulk or flooding somebody's inbox with reset emails.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $limiter = self::LIMITERS[(string) $request->route()?->getName()] ?? null;

        if ($limiter === null || ! $request->isMethod('POST')) {
            return $next($request);
        }

        return $this->throttle->handle($request, $next, $limiter);
    }
}
