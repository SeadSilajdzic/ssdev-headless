<?php

namespace Ssdev\Headless\Console;

use Illuminate\Console\Command;
use Ssdev\Headless\Publishing\PublishedFiles;

final class PublishCommand extends Command
{
    protected $signature = 'headless:publish
        {path : File inside resources/js, e.g. pages/Dashboard.vue}
        {--force : Overwrite an already published file}';

    protected $description = 'Copy a single headless frontend file into your project so you can customize it';

    public function handle(PublishedFiles $published): int
    {
        $path = (string) $this->argument('path');
        $packageJsDir = (string) realpath(__DIR__.'/../../resources/js');
        $source = realpath($packageJsDir.'/'.$path);

        if ($source === false || ! is_file($source)) {
            $this->components->error("File [{$path}] does not exist in the package.");

            return self::FAILURE;
        }

        if (! str_starts_with($source, $packageJsDir.DIRECTORY_SEPARATOR)) {
            $this->components->error("Invalid path [{$path}].");

            return self::FAILURE;
        }

        $relativePath = str_replace('\\', '/', substr($source, strlen($packageJsDir) + 1));
        $target = $published->projectPath($relativePath);

        if ($published->isPublished($relativePath) && ! $this->option('force')) {
            $this->components->error("[{$target}] is already published. Use --force to overwrite.");

            return self::FAILURE;
        }

        $published->publish($relativePath);

        $this->components->info("Published [{$target}]. This copy no longer receives package updates; headless:diff shows what it misses.");

        return self::SUCCESS;
    }
}
