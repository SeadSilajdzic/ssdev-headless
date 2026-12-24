<?php

namespace Ssdev\Headless\Setup;

use Illuminate\Support\Facades\Process;
use Throwable;

/**
 * Starts the setup in a process of its own, which goes on after the request has been answered.
 */
final class SetupLauncher
{
    public function __construct(private SetupProgress $progress, private SetupEnvironment $environment) {}

    /**
     * @param  list<string>  $features
     */
    public function launch(array $features, bool $replaceFiles): bool
    {
        if (! $this->progress->reserve($features)) {
            return false;
        }

        $command = implode(' ', array_map(escapeshellarg(...), [
            $this->environment->phpBinary(),
            'artisan',
            'headless:setup:run',
            '--features='.implode(',', $features),
            ...($replaceFiles ? ['--force'] : []),
        ])).' > '.escapeshellarg($this->progress->logPath()).' 2>&1';

        try {
            Process::path(base_path())
                ->env($this->environment->variables())
                ->quietly()
                ->run(PHP_OS_FAMILY === 'Windows' ? "start \"\" /b cmd /c \"{$command}\"" : "nohup {$command} < /dev/null &");
        } catch (Throwable $exception) {
            report($exception);
            $this->progress->fail("The background process could not be started. {$exception->getMessage()}");
        }

        return true;
    }
}
