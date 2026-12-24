<?php

namespace Ssdev\Headless;

use Illuminate\Console\Events\CommandFinished;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Ssdev\Headless\Account\AdminAccess;
use Ssdev\Headless\Account\DirectAdminAccess;
use Ssdev\Headless\Api\TokenAbilityGate;
use Ssdev\Headless\Auth\ApiSignInChallenge;
use Ssdev\Headless\Auth\AppRedirectHost;
use Ssdev\Headless\Auth\FortifyIntegration;
use Ssdev\Headless\Auth\NoApiSignInChallenge;
use Ssdev\Headless\Auth\RateLimits;
use Ssdev\Headless\Auth\RedirectHost;
use Ssdev\Headless\Console\AddCommand;
use Ssdev\Headless\Console\CreateAdminCommand;
use Ssdev\Headless\Console\DiffCommand;
use Ssdev\Headless\Console\GrantPermissionsCommand;
use Ssdev\Headless\Console\InstallCommand;
use Ssdev\Headless\Console\PublishCommand;
use Ssdev\Headless\Console\RunSetupCommand;
use Ssdev\Headless\Console\SyncPermissionsCommand;
use Ssdev\Headless\Console\UpgradeCommand;
use Ssdev\Headless\Features\Feature;
use Ssdev\Headless\Features\FeatureBootstrapper;
use Ssdev\Headless\Features\FeatureCatalog;
use Ssdev\Headless\Features\FeatureModule;
use Ssdev\Headless\Features\FeatureRegistry;
use Ssdev\Headless\Installation\ProjectFiles;
use Ssdev\Headless\Navigation\NavigationGroup;
use Ssdev\Headless\Navigation\NavigationItem;
use Ssdev\Headless\Navigation\NavigationRegistry;
use Ssdev\Headless\Permissions\PermissionRegistry;
use Ssdev\Headless\Publishing\PublishedFiles;
use Ssdev\Headless\Routing\PackageRoutes;
use Ssdev\Headless\Setup\SetupAccess;
use Ssdev\Headless\Setup\SetupHint;
use Ssdev\Headless\Setup\SetupProgress;
use Ssdev\Headless\Support\Isolation;
use Ssdev\Headless\Support\PackageConfig;
use Ssdev\Headless\Support\SharedIsolation;
use Ssdev\Headless\Translations\HeadlessTranslations;

class HeadlessServiceProvider extends ServiceProvider
{
    // Features whose texts are in a language file of the same name, sent to the browser only while they are on.
    private const FEATURE_TEXTS = [Feature::Crm->value, Feature::Booking->value, Feature::Shop->value, Feature::Cms->value];

    public function register(): void
    {
        if (! $this->app->configurationIsCached()) {
            $config = $this->app['config'];
            $config->set('headless', PackageConfig::merge(require __DIR__.'/../config/headless.php', $config->get('headless', [])));
        }

        $this->app->singleton(FortifyIntegration::class);
        $this->app->make(FortifyIntegration::class)->register();

        // Gate::before callbacks run in order and Spatie's says yes on its own, so this one must come first.
        $this->app->booting(fn () => $this->app->make(TokenAbilityGate::class)->register());

        $this->app->singleton(FeatureRegistry::class, fn ($app) => new FeatureRegistry(
            $app->make(FeatureCatalog::class)->modules(),
            $app['config']->get('headless.features', []),
        ));

        $this->app->bind(ApiSignInChallenge::class, NoApiSignInChallenge::class);
        $this->app->bind(AdminAccess::class, DirectAdminAccess::class);
        $this->app->bind(Isolation::class, SharedIsolation::class);
        $this->app->bind(RedirectHost::class, AppRedirectHost::class);

        // After the Fortify setup and default bindings, so features can extend them; registered here so they boot after this provider.
        $this->app->make(FeatureBootstrapper::class)->registerProviders($this->app->make(FeatureRegistry::class));

        $this->app->singleton(HeadlessTranslations::class, fn ($app) => new HeadlessTranslations(
            $app['translator'],
            __DIR__.'/../lang',
            array_values(array_filter(self::FEATURE_TEXTS, fn (string $feature) => ! $app->make(FeatureRegistry::class)->isEnabled($feature))),
        ));

        $this->app->singleton(NavigationRegistry::class);

        $this->app->singleton(PermissionRegistry::class, fn ($app) => new PermissionRegistry([
            ...$app['config']->get('headless.permissions', []),
            ...array_merge(...array_map(fn (FeatureModule $module) => $module->permissions(), $app->make(FeatureRegistry::class)->enabled())),
        ]));

        $this->app->bind(ProjectFiles::class, fn ($app) => new ProjectFiles($app->basePath(), $app->make(Filesystem::class)));
        $this->app->singleton(SetupProgress::class, fn ($app) => new SetupProgress($app->storagePath('framework/cache'), $app->make(Filesystem::class)));
        $this->app->bind(PublishedFiles::class, fn ($app) => new PublishedFiles($app->make(ProjectFiles::class), (string) realpath(__DIR__.'/../resources/js')));
    }

    public function boot(NavigationRegistry $navigation, FortifyIntegration $fortify, RateLimits $rateLimits): void
    {
        $fortify->boot();
        $rateLimits->register();

        $this->loadTranslationsFrom(__DIR__.'/../lang', 'headless');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'headless');
        $this->registerRoutes();

        $navigation->add(new NavigationItem(
            'dashboard',
            'headless::navigation.dashboard',
            'headless.dashboard',
            'layout-dashboard',
            NavigationGroup::Main,
        ));

        $navigation->add(new NavigationItem(
            'profile',
            'headless::navigation.profile',
            'headless.profile.edit',
            'user',
            NavigationGroup::Account,
        ));

        $navigation->add(new NavigationItem(
            'security',
            'headless::navigation.security',
            'headless.security.edit',
            'shield',
            NavigationGroup::Account,
            order: 10,
        ));

        if (config('headless.api.enabled')) {
            $navigation->add(new NavigationItem(
                'api-tokens',
                'headless::navigation.api_tokens',
                'headless.api-tokens.index',
                'key',
                NavigationGroup::Account,
                order: 20,
            ));
        }

        $this->publishes([
            __DIR__.'/../config/headless.php' => config_path('headless.php'),
        ], 'headless-config');

        $this->publishes([
            __DIR__.'/../lang' => $this->app->langPath('vendor/headless'),
        ], 'headless-lang');

        $this->publishes([
            __DIR__.'/../resources/views' => resource_path('views/vendor/headless'),
        ], 'headless-views');

        if ($this->app->runningInConsole()) {
            $this->commands([InstallCommand::class, AddCommand::class, PublishCommand::class, DiffCommand::class, SyncPermissionsCommand::class, GrantPermissionsCommand::class, UpgradeCommand::class, CreateAdminCommand::class, RunSetupCommand::class]);
            Event::listen(CommandFinished::class, SetupHint::class);
        }
    }

    private function registerRoutes(): void
    {
        PackageRoutes::web(__DIR__.'/../routes/web.php');
        PackageRoutes::web(__DIR__.'/../routes/auth.php');
        PackageRoutes::web(__DIR__.'/../routes/settings.php');
        PackageRoutes::api(__DIR__.'/../routes/api.php');

        if ($this->app->make(SetupAccess::class)->isEnabled()) {
            $this->loadRoutesFrom(__DIR__.'/../routes/setup.php');
        }
    }
}
