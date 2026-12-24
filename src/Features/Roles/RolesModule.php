<?php

namespace Ssdev\Headless\Features\Roles;

use Ssdev\Headless\Features\Feature;
use Ssdev\Headless\Features\FeatureModule;
use Ssdev\Headless\Features\ModuleGroup;

final class RolesModule implements FeatureModule
{
    public const ADMIN_ROLE = 'Administrator';

    public function key(): string
    {
        return Feature::Roles->value;
    }

    public function label(): string
    {
        return 'Roles & permissions';
    }

    public function description(): string
    {
        return 'Roles built from permissions, and the people who hold them.';
    }

    public function group(): ModuleGroup
    {
        return ModuleGroup::Access;
    }

    public function companions(): array
    {
        return [];
    }

    public function composerPackages(): array
    {
        return [];
    }

    public function serviceProvider(): string
    {
        return RolesServiceProvider::class;
    }

    public function installSteps(): array
    {
        return [];
    }

    // The permission tables and the HasRoles trait are part of the core.
    public function migrations(): array
    {
        return [];
    }

    public function userTraits(): array
    {
        return [];
    }

    public function permissions(): array
    {
        return [RolePermission::class];
    }

    public function apiContractTest(): string
    {
        return 'HeadlessRolesApiContractTest.php';
    }
}
