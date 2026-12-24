<?php

namespace Ssdev\Headless\Setup;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\IpUtils;

/**
 * The setup page changes the project's files without a sign-in, so only the developer's own computer may reach it.
 */
final class SetupAccess
{
    public const PATH = 'ssdev-headless';

    public const TOKEN_HEADER = 'X-Headless-Setup';

    private const LOOPBACK = ['127.0.0.0/8', '::1'];

    private const LOCAL_HOSTS = ['localhost', '*.localhost', '*.test', '127.0.0.1', '[::1]'];

    private const PROXY_HEADERS = ['Forwarded', 'X-Forwarded-For', 'X-Forwarded-Host', 'X-Real-IP'];

    public function __construct(private Application $app, private Repository $config) {}

    public function isEnabled(): bool
    {
        return $this->app->environment('local') && (bool) $this->config->get('headless.setup.enabled');
    }

    public function allows(Request $request): bool
    {
        return $this->isEnabled()
            && $this->comesFromThisComputer($request)
            && $this->isLocalHost($request->getHost());
    }

    public function isSetupRequest(Request $request): bool
    {
        return $this->isEnabled() && $request->is(self::PATH, self::PATH.'/*');
    }

    public function token(): string
    {
        return hash_hmac('sha256', 'headless-setup', (string) $this->config->get('app.key'));
    }

    public function hasToken(Request $request): bool
    {
        return hash_equals($this->token(), (string) $request->header(self::TOKEN_HEADER));
    }

    private function comesFromThisComputer(Request $request): bool
    {
        // A tunnel or a proxy connects from this computer on behalf of someone else.
        foreach (self::PROXY_HEADERS as $header) {
            if ($request->headers->has($header)) {
                return false;
            }
        }

        $address = (string) $request->server('REMOTE_ADDR');

        return IpUtils::checkIp($address, self::LOOPBACK)
            // Sail's container sees the host computer as Docker's private gateway.
            || (getenv('LARAVEL_SAIL') === '1' && IpUtils::isPrivateIp($address));
    }

    /**
     * Without this check a website could point its own domain at 127.0.0.1 and use the page from the developer's browser.
     */
    private function isLocalHost(string $host): bool
    {
        return Str::is(self::LOCAL_HOSTS, $host)
            || $host === parse_url((string) $this->config->get('app.url'), PHP_URL_HOST);
    }
}
