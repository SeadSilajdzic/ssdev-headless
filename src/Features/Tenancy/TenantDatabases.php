<?php

namespace Ssdev\Headless\Features\Tenancy;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\DatabaseManager;
use RuntimeException;
use Ssdev\Headless\Permissions\PermissionSynchronizer;

/**
 * Creates, migrates and drops the databases of tenants that have one of their own (headless.tenancy.separate_databases).
 */
final class TenantDatabases
{
    private const DEFAULT_PREFIX = 'tenant_';

    private const SQLITE = 'sqlite';

    private const POSTGRESQL = 'pgsql';

    public function __construct(
        private TenantConnections $connections,
        private DatabaseManager $database,
        private Kernel $console,
        private PermissionSynchronizer $permissions,
        private Repository $config,
        private Application $app,
    ) {}

    /**
     * Whether new tenants get a database of their own; existing ones stay where they are.
     */
    public function enabled(): bool
    {
        return (bool) $this->config->get('headless.tenancy.separate_databases');
    }

    /**
     * The name is saved only once the database exists, so a later drop never removes one this tenant did not create.
     */
    public function create(Tenant $tenant): void
    {
        $name = $this->newName($tenant);

        if ($this->driver() === self::SQLITE && file_exists($name)) {
            throw new RuntimeException("The database [{$name}] already exists.");
        }

        $this->administer(fn (string $connection) => $this->database->connection($connection)->getSchemaBuilder()->createDatabase($name));
        $tenant->forceFill(['database' => $name])->save();

        $this->migrate($tenant);
    }

    /**
     * Runs the application's migrations in the tenant's database and adds permissions that are missing there.
     */
    public function migrate(Tenant $tenant): void
    {
        $tenant->execute(function (Tenant $tenant): void {
            $connection = $this->connections->nameFor($tenant);
            // Fails when the database is gone; migrate --force would create an empty one in its place.
            $this->database->connection($connection)->getPdo();

            $status = $this->console->call('migrate', [
                '--database' => $connection,
                '--force' => true,
                ...$this->migrationPaths(),
                ...$this->schemaDump(),
            ]);

            if ($status !== 0) {
                throw new RuntimeException("The database of tenant [{$tenant->subdomain}] could not be migrated: ".trim($this->console->output()));
            }

            $this->permissions->sync();
        });
    }

    public function drop(string $name): void
    {
        $this->administer(function (string $connection) use ($name): void {
            $administration = $this->database->connection($connection);

            if ($this->driver() === self::POSTGRESQL) {
                // PostgreSQL refuses while a worker is still connected, unless told to disconnect it.
                $administration->statement('drop database if exists "'.str_replace('"', '""', $name).'" with (force)');

                return;
            }

            $administration->getSchemaBuilder()->dropDatabaseIfExists($name);
        });
    }

    /**
     * @param  callable(string): mixed  $action
     */
    private function administer(callable $action): void
    {
        $connection = $this->connections->registerAdministration();

        try {
            $action($connection);
        } finally {
            $this->database->purge($connection);
        }
    }

    private function newName(Tenant $tenant): string
    {
        $central = $this->connections->centralConfig();
        $prefix = $this->config->get('headless.tenancy.database_prefix');

        if ($this->driver() === self::SQLITE) {
            return $this->app->databasePath(($prefix ?? self::DEFAULT_PREFIX).$tenant->id.'.sqlite');
        }

        // Named after the central database, so two applications on one server do not meet.
        return ($prefix ?? $central['database'].'_'.self::DEFAULT_PREFIX).$tenant->id;
    }

    private function driver(): string
    {
        return (string) $this->connections->centralConfig()['driver'];
    }

    /**
     * @return array<string, mixed>
     */
    private function migrationPaths(): array
    {
        $paths = (array) $this->config->get('headless.tenancy.migration_paths', []);

        return $paths === [] ? [] : ['--path' => array_values($paths), '--realpath' => true];
    }

    /**
     * Squashed migrations are dumped under the central connection's name, which migrate would not look for.
     *
     * @return array<string, string>
     */
    private function schemaDump(): array
    {
        foreach (['dump', 'sql'] as $extension) {
            $path = $this->app->databasePath("schema/{$this->connections->central()}-schema.{$extension}");

            if (is_file($path)) {
                return ['--schema-path' => $path];
            }
        }

        return [];
    }
}
