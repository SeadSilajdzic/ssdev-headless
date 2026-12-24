<?php

use Illuminate\Support\Sleep;
use Ssdev\Headless\Setup\SetupEnvironment;
use Ssdev\Headless\Setup\SetupLauncher;
use Ssdev\Headless\Setup\SetupProgress;

const SLOW_ARTISAN = <<<'PHP'
<?php
sleep(2);
echo implode(' ', array_slice($argv, 1)), PHP_EOL;
PHP;

it('starts a process that goes on after the request', function () {
    $files = fixtureProject();
    $files->put('artisan', SLOW_ARTISAN);
    app()->setBasePath(rtrim($files->path(''), '/'));
    $progress = app(SetupProgress::class);
    $startedAt = microtime(true);

    expect(app(SetupLauncher::class)->launch(['crm', 'shop'], true))->toBeTrue()
        ->and(microtime(true) - $startedAt)->toBeLessThan(2);

    for ($attempt = 0; $progress->log() === '' && $attempt < 80; $attempt++) {
        Sleep::for(100)->milliseconds();
    }

    expect($progress->log())->toBe('headless:setup:run --features=crm,shop --force');
});

it('keeps request headers out of the environment', function () {
    putenv('HTTP_PROXY=http://evil.example');

    expect(app(SetupEnvironment::class)->variables()['HTTP_PROXY'])->toBeFalse();
})->after(fn () => putenv('HTTP_PROXY'));

it('restores the profile a web server left out', function () {
    $names = PHP_OS_FAMILY === 'Windows' ? ['APPDATA', 'LOCALAPPDATA'] : ['HOME'];
    $before = array_combine($names, array_map(getenv(...), $names));

    foreach ($names as $name) {
        putenv($name);
    }

    $variables = app(SetupEnvironment::class)->variables();

    foreach ($before as $name => $value) {
        $value === false ? putenv($name) : putenv("{$name}={$value}");
        expect($variables[$name])->toBeDirectory();
    }
});
