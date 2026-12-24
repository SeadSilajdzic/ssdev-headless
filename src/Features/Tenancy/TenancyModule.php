<?php

namespace Ssdev\Headless\Features\Tenancy;

use Ssdev\Headless\Features\Feature;
use Ssdev\Headless\Features\FeatureModule;
use Ssdev\Headless\Features\ModuleGroup;

final class TenancyModule implements FeatureModule
{
    public const TENANTS_MIGRATION = 'create_tenants_table';

    public const USERS_MIGRATION = 'add_tenant_to_users_table';

    public const OWNER_TOKENS_MIGRATION = 'create_tenant_owner_tokens_table';

    public const OWNER_TOKENS_TABLE = 'tenant_owner_tokens';

    public const ROLES_MIGRATION = 'add_tenant_to_roles_table';

    public const TEAMS_MIGRATION = 'add_tenant_to_teams_table';

    public const DATABASE_MIGRATION = 'store_database_name_on_tenants_table';

    public function key(): string
    {
        return Feature::Tenancy->value;
    }

    public function label(): string
    {
        return 'Multi-tenancy';
    }

    public function description(): string
    {
        return 'Customers on their own subdomains, with their data kept apart.';
    }

    public function group(): ModuleGroup
    {
        return ModuleGroup::Organization;
    }

    public function companions(): array
    {
        return [];
    }

    public function composerPackages(): array
    {
        return ['spatie/laravel-multitenancy' => '^4.2'];
    }

    public function serviceProvider(): string
    {
        return TenancyServiceProvider::class;
    }

    public function installSteps(): array
    {
        return [];
    }

    public function migrations(): array
    {
        $directory = __DIR__.'/../../../database/migrations/tenancy/';

        return [
            self::TENANTS_MIGRATION => $directory.self::TENANTS_MIGRATION.'.php',
            self::USERS_MIGRATION => $directory.self::USERS_MIGRATION.'.php',
            self::OWNER_TOKENS_MIGRATION => $directory.self::OWNER_TOKENS_MIGRATION.'.php',
            self::ROLES_MIGRATION => $directory.self::ROLES_MIGRATION.'.php',
            self::TEAMS_MIGRATION => $directory.self::TEAMS_MIGRATION.'.php',
            self::DATABASE_MIGRATION => $directory.self::DATABASE_MIGRATION.'.php',
        ];
    }

    public function userTraits(): array
    {
        return ['BelongsToTenant' => 'use Ssdev\Headless\Features\Tenancy\BelongsToTenant;'];
    }

    public function permissions(): array
    {
        return [TenantPermission::class];
    }

    public function apiContractTest(): string
    {
        return 'HeadlessTenancyApiContractTest.php';
    }
}
