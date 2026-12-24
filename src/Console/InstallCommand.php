<?php

namespace Ssdev\Headless\Console;

use Illuminate\Console\Command;
use Ssdev\Headless\Console\Concerns\OffersMigrationsAndBuild;
use Ssdev\Headless\Features\FeatureModule;
use Ssdev\Headless\Features\FeatureRegistry;
use Ssdev\Headless\Features\UnknownFeatureException;
use Ssdev\Headless\Installation\InstallContext;
use Ssdev\Headless\Installation\Installer;
use Ssdev\Headless\Installation\MissingPackagesException;
use Ssdev\Headless\Installation\ProjectFiles;
use Ssdev\Headless\Permissions\PermissionRegistry;
use Ssdev\Headless\Setup\SetupAccess;
use Ssdev\Headless\Setup\SetupHint;

use function Laravel\Prompts\confirm;

final class InstallCommand extends Command
{
    use OffersMigrationsAndBuild;

    protected $signature = 'headless:install
        {--features= : Comma-separated feature keys}
        {--force : Overwrite changed files without asking}
        {--migrate : Run the database migrations and sync permissions}
        {--npm : Run npm install and npm run build}';

    protected $description = 'Install the headless core and the selected features';

    public function handle(FeatureRegistry $registry, Installer $installer, ProjectFiles $files, PermissionRegistry $permissions, SetupAccess $access): int
    {
        try {
            $features = $this->selectedFeatures($registry);
        } catch (UnknownFeatureException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        try {
            $this->report($installer->run(new InstallContext($files, $features, $this->overwriteConfirmation(...))));
        } catch (MissingPackagesException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->registerPermissions($permissions, $features);

        if ($this->runMigrations()) {
            $this->offerFirstAdmin();
        }

        $built = $this->runNpm();

        if (! $this->option('features') && $access->isEnabled()) {
            $this->components->info(SetupHint::MESSAGE);
        }

        return $built ? self::SUCCESS : self::FAILURE;
    }

    private function offerFirstAdmin(): void
    {
        if ($this->input->isInteractive() && confirm('Create the first admin account now?', default: true)) {
            $this->call('headless:create-admin');
        }
    }

    /**
     * Features that are already installed stay in the run, so their steps can fill in anything missing.
     *
     * @return list<FeatureModule>
     */
    private function selectedFeatures(FeatureRegistry $registry): array
    {
        $option = $this->option('features');
        $installed = array_map(fn (FeatureModule $module) => $module->key(), $registry->enabled());

        $keys = is_string($option) ? array_filter(array_map('trim', explode(',', $option))) : [];

        return array_map(
            fn (string $key) => $registry->find($key) ?? throw UnknownFeatureException::forKey($key),
            array_values(array_unique([...$installed, ...$keys])),
        );
    }
}
