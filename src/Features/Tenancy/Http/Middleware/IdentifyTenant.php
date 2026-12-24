<?php

namespace Ssdev\Headless\Features\Tenancy\Http\Middleware;

use Closure;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\Request;
use Ssdev\Headless\Features\Tenancy\Tenant;
use Ssdev\Headless\Features\Tenancy\TenantHosts;
use Ssdev\Headless\Features\Tenancy\TenantSessions;
use Ssdev\Headless\Setup\SetupAccess;
use Symfony\Component\HttpFoundation\Response;

/**
 * Any host that is neither the central domain nor a tenant's subdomain is refused, so it never falls back to the central level.
 */
final class IdentifyTenant
{
    public function __construct(
        private TenantHosts $hosts,
        private Repository $config,
        private TenantSessions $sessions,
        private SetupAccess $setup,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $host = $request->getHost();

        if ($this->hosts->isCentral($host) || $this->answersOnAnyHost($request)) {
            Tenant::forgetCurrent();
            $this->sessions->reconnect();

            return $next($request);
        }

        $subdomain = $this->hosts->subdomainOf($host);
        $tenant = $subdomain === null ? null : Tenant::query()->where('subdomain', $subdomain)->first();

        if ($tenant === null) {
            abort(Response::HTTP_NOT_FOUND);
        }

        $tenant->makeCurrent();
        $this->sessions->reconnect();

        return $next($request);
    }

    private function answersOnAnyHost(Request $request): bool
    {
        // The setup page turns tenancy on before anyone could tell it which domain is the central one.
        return $request->is(...$this->config->get('headless.tenancy.any_host_paths', []))
            || $this->setup->isSetupRequest($request);
    }
}
