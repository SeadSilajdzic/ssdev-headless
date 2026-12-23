<?php

namespace Ssdev\Headless\Tests;

use Composer\InstalledVersions;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\Event;
use Inertia\ServiceProvider as InertiaServiceProvider;
use Laravel\Fortify\FortifyServiceProvider;
use Laravel\Sanctum\SanctumServiceProvider;
use Orchestra\Testbench\Concerns\WithLaravelMigrations;
use Orchestra\Testbench\TestCase as Orchestra;
use Spatie\Permission\PermissionServiceProvider;
use Ssdev\Headless\HeadlessServiceProvider;
use Ssdev\Headless\Http\Middleware\HandleHeadlessInertiaRequests;
use Workbench\App\Models\User;

abstract class TestCase extends Orchestra
{
    use WithLaravelMigrations {
        setUpWithLaravelMigrations as loadLaravelMigrationsOnSetUp;
    }

    private static ?string $migratedTestCase = null;

    protected function setUp(): void
    {
        // Parallel processes rewriting one provider manifest at once fail on Windows, so each process gets its own.
        $_SERVER['APP_SERVICES_CACHE'] = 'bootstrap/cache/services-'.(getenv('TEST_TOKEN') ?: 'serial').'.php';

        // MySQL and PostgreSQL are migrated once per process, but each feature's test case loads other migrations.
        if (self::$migratedTestCase !== get_parent_class($this)) {
            RefreshDatabaseState::$migrated = false;
            self::$migratedTestCase = get_parent_class($this) ?: null;
        }

        parent::setUp();

        $this->withoutVite();

        $this->app->make(Kernel::class)->appendMiddlewareToGroup('web', HandleHeadlessInertiaRequests::class);

        // Laravel applications register this listener themselves; the Testbench skeleton does not.
        Event::listen(Registered::class, SendEmailVerificationNotification::class);
    }

    /**
     * Once a persistent database holds this test case's schema, Testbench would migrate nothing and roll every
     * migration back after the test, which MySQL refuses while foreign keys point between the tables.
     */
    protected function loadMigrationsFrom(array|string $paths): void
    {
        if (! RefreshDatabaseState::$migrated) {
            parent::loadMigrationsFrom($paths);
        }
    }

    protected function setUpWithLaravelMigrations(): void
    {
        if (! RefreshDatabaseState::$migrated) {
            $this->loadLaravelMigrationsOnSetUp();
        }
    }

    protected function getPackageProviders($app): array
    {
        return [InertiaServiceProvider::class, FortifyServiceProvider::class, PermissionServiceProvider::class, SanctumServiceProvider::class, HeadlessServiceProvider::class];
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../workbench/database/migrations');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        // The workbench user is always soft deletable, so the user management columns exist in every test.
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations/users');
        $this->loadMigrationsFrom(InstalledVersions::getInstallPath('laravel/sanctum').'/database/migrations');
        $this->loadMigrationsFrom(InstalledVersions::getInstallPath('laravel/fortify').'/database/migrations');
    }

    protected function defineEnvironment($app): void
    {
        // SQLite in memory unless DB_CONNECTION names another, as the CI matrix does for MySQL and PostgreSQL.
        $app['config']->set('database.default', getenv('DB_CONNECTION') ?: 'testing');
        $app['config']->set('auth.providers.users.model', User::class);
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
        $app['config']->set('view.compiled', $this->compiledViewsDirectory());
    }

    /**
     * Parallel processes compiling the same view at once fail on Windows as well, so each process gets its own directory.
     */
    private function compiledViewsDirectory(): string
    {
        $directory = sys_get_temp_dir().'/headless-views-'.(getenv('TEST_TOKEN') ?: 'serial');

        if (! is_dir($directory)) {
            mkdir($directory, recursive: true);
        }

        return $directory;
    }
}
