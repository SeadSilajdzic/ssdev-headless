<?php

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Ssdev\Headless\Publishing\PublishedFiles;
use Ssdev\Headless\Publishing\PublishedFileStatus;

use function Pest\Laravel\artisan;

const DASHBOARD = 'pages/Dashboard.vue';

const DASHBOARD_COPY = PublishedFiles::DIRECTORY.'/'.DASHBOARD;

it('keeps a customized copy current while the package file stays the same', function () {
    $files = fixtureProject();
    artisan('headless:publish', ['path' => DASHBOARD])->assertSuccessful();
    $files->put(DASHBOARD_COPY, 'customized');

    expect(app(PublishedFiles::class)->statuses())->toBe([DASHBOARD => PublishedFileStatus::Current]);
    artisan('headless:upgrade')->doesntExpectOutputToContain('may miss changes')->assertSuccessful();
});

it('reports a copy whose package file changed since it was published', function () {
    $files = fixtureProject();
    $files->put(DASHBOARD_COPY, 'customized');
    $files->putJson(PublishedFiles::MANIFEST, [DASHBOARD => 'hash of an older version']);

    artisan('headless:diff')->expectsOutputToContain('package changed')->assertSuccessful();
    artisan('headless:upgrade')->expectsOutputToContain(DASHBOARD)->assertSuccessful();
});

it('treats a copy without a record as unknown unless it equals the package file', function () {
    $files = fixtureProject();
    $files->put(DASHBOARD_COPY, 'customized');
    expect(app(PublishedFiles::class)->statuses())->toBe([DASHBOARD => PublishedFileStatus::Unrecorded]);

    // Checked out with Windows line endings.
    $files->put(DASHBOARD_COPY, str_replace("\n", "\r\n", str_replace("\r\n", "\n", (string) file_get_contents(__DIR__.'/../../../resources/js/'.DASHBOARD))));
    expect(app(PublishedFiles::class)->statuses())->toBe([DASHBOARD => PublishedFileStatus::Current]);
});

it('reports copies the package no longer ships and ignores files of the application itself', function () {
    $files = fixtureProject();
    $files->put(PublishedFiles::DIRECTORY.'/pages/Gone.vue', 'old');
    $files->put(PublishedFiles::DIRECTORY.'/pages/Mine.vue', 'mine');
    $files->putJson(PublishedFiles::MANIFEST, ['pages/Gone.vue' => 'hash']);

    expect(app(PublishedFiles::class)->statuses())->toBe(['pages/Gone.vue' => PublishedFileStatus::Removed]);

    artisan('headless:diff', ['path' => 'pages/Gone.vue', '--reviewed' => true])->assertSuccessful();
    expect(app(PublishedFiles::class)->statuses())->toBe([]);
});

it('shows what differs between the copy and the package', function () {
    $files = fixtureProject();
    $files->put(DASHBOARD_COPY, "only in the copy\n");

    // Read as a whole: on Laravel 12 one write satisfies only one expected output.
    $this->withoutMockingConsoleOutput();

    expect(Artisan::call('headless:diff', ['path' => DASHBOARD, '--no-ansi' => true]))->toBe(Command::SUCCESS)
        ->and(Artisan::output())->toContain('-only in the copy')->toContain('+<script setup lang="ts">');
});

it('stops reporting a copy once it is marked as reviewed', function () {
    $files = fixtureProject();
    $files->put(DASHBOARD_COPY, 'customized');

    artisan('headless:diff', ['path' => DASHBOARD, '--reviewed' => true])->assertSuccessful();

    expect(app(PublishedFiles::class)->needingReview())->toBe([])
        ->and($files->get(DASHBOARD_COPY))->toBe('customized');
});

it('refuses files that are not published', function (array $arguments) {
    fixtureProject();

    artisan('headless:diff', $arguments)->assertFailed();
})->with([
    'not published' => [['path' => DASHBOARD]],
    'outside the package' => [['path' => '../../../../composer.json']],
    'reviewed without a file' => [['--reviewed' => true]],
]);
