<?php

namespace Ssdev\Headless\Console\Concerns;

use function Laravel\Prompts\confirm;

/**
 * Migrates and builds when --migrate and --npm ask for it, and asks in the terminal otherwise.
 */
trait OffersMigrationsAndBuild
{
    use RunsInstaller;

    private function runMigrations(): bool
    {
        $shouldRun = $this->option('migrate')
            || ($this->input->isInteractive() && confirm('Run database migrations now?', default: true));

        if (! $shouldRun) {
            return false;
        }

        $this->migrate();

        return true;
    }

    private function runNpm(): bool
    {
        $shouldRun = $this->option('npm')
            || ($this->input->isInteractive() && confirm('Run npm install and npm run build now?', default: true));

        return ! $shouldRun || $this->buildFrontend();
    }
}
