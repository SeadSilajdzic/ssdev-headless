<?php

namespace Ssdev\Headless\Tests\Support;

use Composer\InstalledVersions;
use Illuminate\Support\Facades\DB;
use Ssdev\Headless\Features\Tenancy\Tenant;
use Ssdev\Headless\Features\Tenancy\TenantDatabases;

use function Orchestra\Testbench\default_migration_path;

abstract class TenantDatabasesTestCase extends AllFeaturesTestCase
{
    /** @var list<string> databases created by the running test */
    private array $databases = [];

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'headless.tenancy.separate_databases' => true,
            // Unique per run, as the test transaction hides tenant ids from parallel processes.
            'headless.tenancy.database_prefix' => 'headless_test_'.bin2hex(random_bytes(4)).'_',
            'headless.tenancy.migration_paths' => array_map(realpath(...), [
                default_migration_path(),
                __DIR__.'/../../workbench/database/migrations',
                __DIR__.'/../../database/migrations',
                __DIR__.'/../../database/migrations/users',
                __DIR__.'/../../database/migrations/teams',
                __DIR__.'/../../database/migrations/crm',
                __DIR__.'/../../database/migrations/booking',
                __DIR__.'/../../database/migrations/shop',
                __DIR__.'/../../database/migrations/cms',
                __DIR__.'/../../database/migrations/tenancy',
                InstalledVersions::getInstallPath('laravel/sanctum').'/database/migrations',
                InstalledVersions::getInstallPath('laravel/fortify').'/database/migrations',
            ]),
        ]);

        DB::connection()->listen(function ($query): void {
            if (str_starts_with($query->sql, 'update') && str_contains($query->sql, 'tenants')) {
                array_push($this->databases, ...array_filter($query->bindings, fn ($value) => is_string($value) && str_contains($value, 'headless_test_')));
            }
        });
    }

    protected function tearDown(): void
    {
        // The test transaction is rolled back on the default connection, which a request may have left on a tenant.
        Tenant::forgetCurrent();

        try {
            foreach ($this->databases as $database) {
                $this->app->make(TenantDatabases::class)->drop($database);
            }
        } finally {
            parent::tearDown();
        }
    }
}
