<?php

namespace Ssdev\Headless\Tests\Support;

use Ssdev\Headless\Tests\TestCase;

abstract class SetupPageTestCase extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        // The page's routes exist only in the local environment, which is read while the package boots.
        $app->detectEnvironment(fn () => 'local');
    }
}
