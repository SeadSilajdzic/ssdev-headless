<?php

namespace Ssdev\Headless\Features\Crm;

use Ssdev\Headless\Features\Feature;
use Ssdev\Headless\Features\FeatureModule;
use Ssdev\Headless\Features\ModuleGroup;

final class CrmModule implements FeatureModule
{
    public const MIGRATION = 'create_crm_tables';

    public function key(): string
    {
        return Feature::Crm->value;
    }

    public function label(): string
    {
        return 'CRM';
    }

    public function description(): string
    {
        return 'Companies, contacts, a deals board, notes and tasks. Customers from booking and the shop become contacts.';
    }

    public function group(): ModuleGroup
    {
        return ModuleGroup::Systems;
    }

    public function companions(): array
    {
        return [Feature::Roles->value => 'Without roles, the permissions of this module can only be given out from the command line.'];
    }

    public function composerPackages(): array
    {
        return [];
    }

    public function serviceProvider(): string
    {
        return CrmServiceProvider::class;
    }

    public function installSteps(): array
    {
        return [];
    }

    public function migrations(): array
    {
        return [self::MIGRATION => __DIR__.'/../../../database/migrations/crm/'.self::MIGRATION.'.php'];
    }

    public function userTraits(): array
    {
        return [];
    }

    public function permissions(): array
    {
        return [CrmPermission::class];
    }

    public function apiContractTest(): string
    {
        return 'HeadlessCrmApiContractTest.php';
    }
}
