<?php

namespace Ssdev\Headless\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;
use Ssdev\Headless\Installation\ProjectFiles;
use Ssdev\Headless\Publishing\PublishedFiles;
use Ssdev\Headless\Publishing\PublishedFileStatus;
use Symfony\Component\Console\Output\OutputInterface;

final class DiffCommand extends Command
{
    // git diff --no-index exits with 1 when the files differ and with more when it could not compare them.
    private const GIT_FILES_DIFFER = 1;

    protected $signature = 'headless:diff
        {path? : Published file, e.g. pages/Dashboard.vue}
        {--reviewed : Mark the file as up to date with the package}';

    protected $description = 'Compare your published frontend files with the versions the package ships now';

    public function handle(PublishedFiles $published, ProjectFiles $files): int
    {
        $path = $this->argument('path');

        if ($path === null) {
            return $this->option('reviewed') ? $this->refuse('Name the file you reviewed.') : $this->listFiles($published);
        }

        $path = str_replace('\\', '/', $path);
        $status = $published->statuses()[$path] ?? null;

        if ($status === null) {
            return $this->refuse("[{$path}] is not published from the package.");
        }

        if ($this->option('reviewed')) {
            $published->markReviewed($path);
            $this->components->info("[{$path}] is marked as up to date with the package.");

            return self::SUCCESS;
        }

        if ($status === PublishedFileStatus::Removed) {
            $this->components->warn("The package no longer ships [{$path}]. Delete your copy if nothing of yours uses it.");

            return self::SUCCESS;
        }

        return $this->showDifference($files->path($published->projectPath($path)), $published->packagePath($path));
    }

    private function listFiles(PublishedFiles $published): int
    {
        $statuses = $published->statuses();

        if ($statuses === []) {
            $this->components->info('No package files are published.');

            return self::SUCCESS;
        }

        $this->table(['File', 'Status'], array_map(
            fn (string $path, PublishedFileStatus $status) => [$path, $status->value],
            array_keys($statuses),
            $statuses,
        ));

        if ($published->needingReview() !== []) {
            $this->components->warn('Run [php artisan headless:diff <file>] to compare a file, and add --reviewed once your copy has what it needs.');
        }

        return self::SUCCESS;
    }

    private function showDifference(string $copy, string $package): int
    {
        $result = Process::run(['git', 'diff', '--no-index', '--ignore-cr-at-eol', $this->output->isDecorated() ? '--color=always' : '--color=never', '--', $copy, $package]);

        if ($result->exitCode() > self::GIT_FILES_DIFFER) {
            return $this->refuse("Git could not compare the files. Compare [{$copy}] with [{$package}] yourself.");
        }

        if (trim($result->output()) === '') {
            $this->components->info('Your copy is the same as the package version.');

            return self::SUCCESS;
        }

        $this->components->info('Lines with - are in your copy, lines with + are in the package.');
        $this->output->writeln($result->output(), OutputInterface::OUTPUT_RAW);

        return self::SUCCESS;
    }

    private function refuse(string $message): int
    {
        $this->components->error($message);

        return self::FAILURE;
    }
}
