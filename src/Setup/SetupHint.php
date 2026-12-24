<?php

namespace Ssdev\Headless\Setup;

use Illuminate\Console\Events\CommandFinished;
use Ssdev\Headless\Installation\ProjectFiles;

/**
 * Composer runs package:discover at the end of composer require, which is where a new user should learn about the page.
 */
final class SetupHint
{
    public const MESSAGE = 'Open /ssdev-headless in your application to choose features, e.g. http://localhost:8000/ssdev-headless after [php artisan serve].';

    private const DISCOVER_COMMAND = 'package:discover';

    private const CONFIG_PATH = 'config/headless.php';

    public function __construct(private SetupAccess $access, private ProjectFiles $files) {}

    public function handle(CommandFinished $event): void
    {
        if ($event->command !== self::DISCOVER_COMMAND || ! $this->access->isEnabled() || $this->files->exists(self::CONFIG_PATH)) {
            return;
        }

        $event->output->writeln(['', '  <info>Laravel Headless is ready to set up.</info>', '  '.self::MESSAGE, '']);
    }
}
