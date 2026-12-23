<?php

namespace Ssdev\Headless\Features\Cms;

use Ssdev\Headless\Features\Feature;
use Ssdev\Headless\Features\FeatureModule;

final class CmsModule implements FeatureModule
{
    public const MIGRATION = 'create_cms_tables';

    public function key(): string
    {
        return Feature::Cms->value;
    }

    public function label(): string
    {
        return 'CMS';
    }

    public function composerPackages(): array
    {
        return [];
    }

    public function serviceProvider(): string
    {
        return CmsServiceProvider::class;
    }

    public function installSteps(): array
    {
        return [];
    }

    public function migrations(): array
    {
        return [self::MIGRATION => __DIR__.'/../../../database/migrations/cms/'.self::MIGRATION.'.php'];
    }

    public function userTraits(): array
    {
        return [];
    }

    public function permissions(): array
    {
        return [CmsPermission::class];
    }

    public function apiContractTest(): string
    {
        return 'HeadlessCmsApiContractTest.php';
    }
}
