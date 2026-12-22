<?php

namespace Ssdev\Headless\Console;

use Illuminate\Console\Command;
use Ssdev\Headless\Features\FeatureRegistry;
use Ssdev\Headless\Installation\MigrationPublisher;
use Ssdev\Headless\Installation\ProjectFiles;
use Ssdev\Headless\Publishing\PublishedFiles;

final class UpgradeCommand extends Command
{
    protected $signature = 'headless:upgrade';

    protected $description = 'Publish migrations added by a newer version of the package and list published files it changed';

    public function handle(MigrationPublisher $publisher, ProjectFiles $files, FeatureRegistry $features, PublishedFiles $publishedFiles): int
    {
        $this->publishMigrations($publisher, $files, $features);
        $this->reportPublishedFiles($publishedFiles);

        return self::SUCCESS;
    }

    private function publishMigrations(MigrationPublisher $publisher, ProjectFiles $files, FeatureRegistry $features): void
    {
        $published = $publisher->publish($files, $features->enabled());

        if ($published === []) {
            $this->components->info('Migrations are up to date.');

            return;
        }

        $this->components->info('Published migrations:');
        $this->components->bulletList($published);
        $this->components->warn('Run [php artisan migrate] to apply them, and check UPGRADE.md for other changes.');
    }

    private function reportPublishedFiles(PublishedFiles $publishedFiles): void
    {
        $needingReview = $publishedFiles->needingReview();

        if ($needingReview === []) {
            return;
        }

        $this->components->warn('Your copies of these files may miss changes in the package:');
        $this->components->bulletList($needingReview);
        $this->components->info('Run [php artisan headless:diff <file>] to compare one.');
    }
}
