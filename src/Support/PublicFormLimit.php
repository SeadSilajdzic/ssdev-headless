<?php

namespace Ssdev\Headless\Support;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Limits, per IP address, how often visitors may send a form that needs no account.
 */
final class PublicFormLimit
{
    public function __construct(
        private Repository $config,
        private Isolation $isolation,
    ) {}

    /**
     * @param  string  $setting  name under headless.rate_limits
     * @param  string  $field  the field the form shows the message on
     */
    public function register(string $name, string $setting, string $field): void
    {
        RateLimiter::for($name, fn (Request $request) => Limit::perMinute((int) $this->config->get("headless.rate_limits.{$setting}"))
            ->by($this->isolation->key((string) $request->ip()))
            ->response(function (Request $request, array $headers) use ($field): Response {
                $message = __('auth.throttle', ['seconds' => $headers['Retry-After'] ?? 60]);

                return $request->expectsJson()
                    ? response()->json(['message' => $message], Response::HTTP_TOO_MANY_REQUESTS, $headers)
                    : back()->withErrors([$field => $message]);
            }));
    }
}
