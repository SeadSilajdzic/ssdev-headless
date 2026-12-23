<?php

namespace Ssdev\Headless\Tests\Support;

use Ssdev\Headless\Features\Feature;
use Ssdev\Headless\Tests\TestCase;

abstract class ShopTestCase extends TestCase
{
    // defineEnvironment() runs after the providers registered, too late for the feature list they read.
    protected function resolveApplicationConfiguration($app)
    {
        parent::resolveApplicationConfiguration($app);

        $app['config']->set('headless.features', [Feature::Shop->value]);
        // As in a Laravel application; Testbench leaves them off, and rows would outlive what they belong to.
        $app['config']->set('database.connections.testing.foreign_key_constraints', true);
    }

    protected function defineDatabaseMigrations(): void
    {
        parent::defineDatabaseMigrations();

        $this->loadMigrationsFrom(__DIR__.'/../../database/migrations/shop');
    }
}
