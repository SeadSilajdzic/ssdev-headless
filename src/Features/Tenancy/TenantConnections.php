<?php

namespace Ssdev\Headless\Features\Tenancy;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Support\ConfigurationUrlParser;

/**
 * Database connections of tenants with a database of their own. Each tenant's connection has its own name, so a model
 * loaded in one tenant is never saved to another one's database.
 */
final class TenantConnections
{
    private const PREFIX = 'tenant_';

    // Creating a database ends a transaction on MySQL and is refused inside one on PostgreSQL, so it gets its own connection.
    private const ADMINISTRATION = 'headless_tenant_administration';

    private const CENTRAL_KEY = 'multitenancy.landlord_database_connection_name';

    public function __construct(private Repository $config) {}

    /**
     * Tenants, queued jobs, cache entries and reset tokens stay on the central connection whichever tenant is current;
     * all of them already carry their tenant.
     */
    public function pinCentral(): void
    {
        if ($this->config->get(self::CENTRAL_KEY) === null) {
            $this->config->set(self::CENTRAL_KEY, $this->config->get('database.default'));
        }

        foreach ((array) $this->config->get('queue.connections', []) as $name => $queue) {
            $this->pinDatabaseDriver("queue.connections.{$name}", $queue, ['connection']);
        }

        foreach ((array) $this->config->get('cache.stores', []) as $name => $store) {
            $this->pinDatabaseDriver("cache.stores.{$name}", $store, ['connection', 'lock_connection']);
        }

        foreach (array_keys((array) $this->config->get('auth.passwords', [])) as $broker) {
            $this->pin("auth.passwords.{$broker}.connection");
        }

        $this->pin('queue.failed.database');
        $this->pin('queue.batching.database');
    }

    public function central(): string
    {
        return (string) $this->config->get(self::CENTRAL_KEY);
    }

    public function nameFor(Tenant $tenant): string
    {
        return self::PREFIX.$tenant->id;
    }

    /**
     * Makes the tenant's connection known and returns its name.
     */
    public function register(Tenant $tenant): string
    {
        $name = $this->nameFor($tenant);
        $this->config->set("database.connections.{$name}", [...$this->centralConfig(), 'database' => $tenant->database]);

        return $name;
    }

    public function registerAdministration(): string
    {
        $this->config->set('database.connections.'.self::ADMINISTRATION, $this->centralConfig());

        return self::ADMINISTRATION;
    }

    /**
     * The URL is read into its parts, as it would otherwise win over the tenant's database name.
     *
     * @return array<string, mixed>
     */
    public function centralConfig(): array
    {
        return (new ConfigurationUrlParser)->parseConfiguration((array) $this->config->get('database.connections.'.$this->central()));
    }

    /**
     * @param  array<string, mixed>  $config
     * @param  list<string>  $keys
     */
    private function pinDatabaseDriver(string $path, array $config, array $keys): void
    {
        if (($config['driver'] ?? null) !== 'database') {
            return;
        }

        foreach ($keys as $key) {
            $this->pin("{$path}.{$key}");
        }
    }

    private function pin(string $key): void
    {
        if ($this->config->get($key) === null) {
            $this->config->set($key, $this->central());
        }
    }
}
