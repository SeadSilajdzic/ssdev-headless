<?php

namespace Ssdev\Headless\Features\Tenancy\Console;

use Illuminate\Console\Command;
use Ssdev\Headless\Features\Tenancy\TenantDatabases;
use Ssdev\Headless\Features\Tenancy\TenantRepository;
use Throwable;

final class MigrateTenantsCommand extends Command
{
    protected $signature = 'headless:tenants:migrate
        {--tenant=* : Only the tenants with these subdomains}';

    protected $description = 'Run the migrations and sync permissions in every tenant database';

    public function handle(TenantRepository $tenants, TenantDatabases $databases): int
    {
        $failed = [];
        $migrated = 0;

        foreach ($tenants->withOwnDatabase((array) $this->option('tenant')) as $tenant) {
            try {
                $databases->migrate($tenant);
                $this->components->info("Migrated [{$tenant->subdomain}].");
                $migrated++;
            } catch (Throwable $exception) {
                // One broken tenant must not keep the others on an old schema.
                report($exception);
                $this->components->error("[{$tenant->subdomain}] failed: {$exception->getMessage()}");
                $failed[] = $tenant->subdomain;
            }
        }

        if ($failed !== []) {
            $this->components->error('Not migrated: '.implode(', ', $failed));

            return self::FAILURE;
        }

        if ($migrated === 0) {
            $this->components->info('No tenant with its own database found.');
        }

        return self::SUCCESS;
    }
}
