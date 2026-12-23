<?php

namespace Ssdev\Headless\Features\Tenancy\Tasks;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Database\DatabaseManager;
use Spatie\Multitenancy\Contracts\IsTenant;
use Spatie\Multitenancy\Tasks\SwitchTenantTask;
use Ssdev\Headless\Features\Tenancy\Tenant;
use Ssdev\Headless\Features\Tenancy\TenantConnections;

/**
 * Inside a tenant with its own database that database is the default, so every model and query without a connection
 * of its own uses it. Sessions follow, as account ids repeat across databases.
 */
final class SwitchTenantDatabase implements SwitchTenantTask
{
    private const DEFAULT_CONNECTION = 'database.default';

    private const SESSION_CONNECTION = 'session.connection';

    private ?string $centralSessions;

    private ?string $current = null;

    public function __construct(
        private Repository $config,
        private DatabaseManager $database,
        private TenantConnections $connections,
    ) {
        $this->centralSessions = $config->get(self::SESSION_CONNECTION);
    }

    public function makeCurrent(IsTenant $tenant): void
    {
        if (! $tenant instanceof Tenant || ! $tenant->hasOwnDatabase()) {
            return;
        }

        $this->current = $this->connections->register($tenant);
        $this->config->set([self::DEFAULT_CONNECTION => $this->current, self::SESSION_CONNECTION => $this->current]);
    }

    public function forgetCurrent(): void
    {
        if ($this->current === null) {
            return;
        }

        $this->config->set([self::DEFAULT_CONNECTION => $this->connections->central(), self::SESSION_CONNECTION => $this->centralSessions]);

        // Workers visit many tenants, so connections are closed; one inside a transaction is left to finish it.
        if ($this->database->connection($this->current)->transactionLevel() === 0) {
            $this->database->purge($this->current);
        }

        $this->current = null;
    }
}
