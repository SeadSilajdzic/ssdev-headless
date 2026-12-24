<?php

namespace Ssdev\Headless\Console;

use Illuminate\Console\Command;
use Ssdev\Headless\Console\Concerns\RunsInstaller;
use Ssdev\Headless\Features\FeatureModule;
use Ssdev\Headless\Features\FeatureRegistry;
use Ssdev\Headless\Installation\InstallContext;
use Ssdev\Headless\Installation\Installer;
use Ssdev\Headless\Installation\ProjectFiles;
use Ssdev\Headless\Installation\StepResult;
use Ssdev\Headless\Installation\StepStatus;
use Ssdev\Headless\Permissions\PermissionRegistry;
use Ssdev\Headless\Setup\SetupPhase;
use Ssdev\Headless\Setup\SetupProgress;
use Throwable;

final class RunSetupCommand extends Command
{
    use RunsInstaller;

    private const BUILD_STEP = 'Build the frontend: run npm install and npm run build in the project.';

    protected $signature = 'headless:setup:run
        {--features= : Comma separated feature keys}
        {--force : Overwrite changed files}';

    protected $description = 'Install what was chosen on the setup page';

    protected $hidden = true;

    public function handle(FeatureRegistry $registry, Installer $installer, ProjectFiles $files, PermissionRegistry $permissions, SetupProgress $progress): int
    {
        // Nobody can answer a question in the background.
        $this->input->setInteractive(false);

        $chosen = array_values(array_filter(explode(',', (string) $this->option('features'))));
        $progress->begin($chosen);

        try {
            $manualSteps = $this->install($progress, $installer, $files, $permissions, array_values(array_filter(
                $registry->available(),
                fn (FeatureModule $module) => $registry->isEnabled($module->key()) || in_array($module->key(), $chosen, true),
            )));
        } catch (Throwable $exception) {
            $progress->fail($exception->getMessage());

            throw $exception;
        }

        $progress->finish($manualSteps);

        return self::SUCCESS;
    }

    /**
     * @param  list<FeatureModule>  $features
     * @return list<string> what is left for the developer to do
     */
    private function install(SetupProgress $progress, Installer $installer, ProjectFiles $files, PermissionRegistry $permissions, array $features): array
    {
        $progress->enter(SetupPhase::Files);
        $results = $installer->run(new InstallContext($files, $features, $this->overwriteConfirmation(...)));
        $this->report($results);
        $this->registerPermissions($permissions, $features);

        $progress->enter(SetupPhase::Database);
        $this->migrate();

        $progress->enter(SetupPhase::Frontend);
        $built = $this->buildFrontend();

        return [
            ...array_values(array_map(
                fn (StepResult $result) => "{$result->description}: {$result->instructions}",
                array_filter($results, fn (StepResult $result) => $result->status === StepStatus::Manual),
            )),
            ...($built ? [] : [self::BUILD_STEP]),
        ];
    }
}
