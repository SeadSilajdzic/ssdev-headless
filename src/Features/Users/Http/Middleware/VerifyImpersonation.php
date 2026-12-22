<?php

namespace Ssdev\Headless\Features\Users\Http\Middleware;

use Closure;
use Illuminate\Foundation\Auth\User;
use Illuminate\Http\Request;
use Ssdev\Headless\Features\Users\ImpersonationService;
use Symfony\Component\HttpFoundation\Response;

/**
 * Checks the admin behind an impersonation on every request: the session belongs to the impersonated user, so ending
 * the admin's own sessions does not reach it.
 */
final class VerifyImpersonation
{
    private const LOGOUT_ROUTE = 'logout';

    public function __construct(private ImpersonationService $impersonation) {}

    public function handle(Request $request, Closure $next, ?string $guard = null): Response
    {
        if (! $request->hasSession() || ! $this->impersonation->isActive($request->session())) {
            return $next($request);
        }

        $user = $request->user($guard);
        $loggingOut = $request->routeIs(self::LOGOUT_ROUTE);

        if ($user instanceof User && ! $loggingOut && $this->impersonation->actor($request->session()) !== null) {
            return $next($request);
        }

        if ($user instanceof User) {
            $this->impersonation->signOut($user, $request->session());
        } else {
            $request->session()->invalidate();
        }

        if ($request->expectsJson()) {
            return $loggingOut
                ? response()->noContent()
                : response()->json(['message' => __('headless::users.impersonation.ended')], Response::HTTP_UNAUTHORIZED);
        }

        $redirect = redirect()->route('login');

        return $loggingOut ? $redirect : $redirect->withErrors(['email' => __('headless::users.impersonation.ended')]);
    }
}
