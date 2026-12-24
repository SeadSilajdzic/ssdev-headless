<?php

namespace Ssdev\Headless\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Ssdev\Headless\Setup\SetupAccess;
use Symfony\Component\HttpFoundation\Response;

final class EnsureSetupIsAllowed
{
    public function __construct(private SetupAccess $access) {}

    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($this->access->allows($request), 404);
        abort_unless($request->isMethodSafe() || $this->access->hasToken($request), 403);

        return $next($request);
    }
}
