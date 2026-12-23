<?php

namespace Ssdev\Headless\Features\Shop;

use Ssdev\Headless\Features\Feature;
use Ssdev\Headless\Features\FeatureModule;

final class ShopModule implements FeatureModule
{
    public const MIGRATION = 'create_shop_tables';

    public function key(): string
    {
        return Feature::Shop->value;
    }

    public function label(): string
    {
        return 'Shop';
    }

    public function composerPackages(): array
    {
        return [];
    }

    public function serviceProvider(): string
    {
        return ShopServiceProvider::class;
    }

    public function installSteps(): array
    {
        return [];
    }

    public function migrations(): array
    {
        return [self::MIGRATION => __DIR__.'/../../../database/migrations/shop/'.self::MIGRATION.'.php'];
    }

    public function userTraits(): array
    {
        return [];
    }

    public function permissions(): array
    {
        return [ShopPermission::class];
    }

    public function apiContractTest(): string
    {
        return 'HeadlessShopApiContractTest.php';
    }
}
