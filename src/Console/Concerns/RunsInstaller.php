<?php

namespace Ssdev\Headless\Console\Concerns;

use Illuminate\Support\Facades\Process;
use Ssdev\Headless\Features\FeatureModule;
use Ssdev\Headless\Installation\StepResult;
use Ssdev\Headless\Installation\StepStatus;
use Ssdev\Headless\Permissions\PermissionRegistry;

use function Laravel\Prompts\confirm;

/**
 * What the commands that install features share around the installer run.
 */
trait RunsInstaller
{
    private function overwriteConfirmation(string $path): bool
    {
        if ($this->option('force')) {
            return true;
        }

        return $this->input->isInteractive() && confirm("Overwrite {$path}?", default: false);
    }

    /**
     * @param  list<StepResult>  $results
     */
    private function report(array $results): void
    {
        $this->table(['Step', 'Status'], array_map(
            fn (StepResult $result) => [$result->description, $result->status->value],
            $results,
        ));

        foreach ($results as $result) {
            if ($result->status === StepStatus::Manual) {
                $this->components->warn("{$result->description}: {$result->instructions}");
            }
        }
    }

    /**
     * Features this run adds are not loaded in this process yet, so their permissions are registered for the sync.
     *
     * @param  list<FeatureModule>  $features
     */
    private function registerPermissions(PermissionRegistry $registry, array $features): void
    {
        foreach ($features as $feature) {
            foreach ($feature->permissions() as $enum) {
                $registry->register($enum);
            }
        }
    }

    private function migrate(): void
    {
        $this->call('migrate', ['--force' => true]);
        $this->call('headless:permissions:sync');
    }

    private function buildFrontend(): bool
    {
        foreach (['npm install', 'npm run build'] as $command) {
            $result = Process::path(base_path())->forever()->run($command, fn (string $type, string $output) => $this->output->write($output));

            if ($result->failed()) {
                $this->components->error("[{$command}] failed.");

                return false;
            }
        }

        return true;
    }
}
