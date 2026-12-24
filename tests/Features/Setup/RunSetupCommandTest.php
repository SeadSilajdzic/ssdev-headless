<?php

use Illuminate\Console\Events\CommandFinished;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Composer;
use Illuminate\Support\Facades\Process;
use Spatie\Permission\Models\Permission;
use Ssdev\Headless\Features\Shop\ShopModule;
use Ssdev\Headless\Installation\InstallContext;
use Ssdev\Headless\Installation\Installer;
use Ssdev\Headless\Setup\ReplaceableFiles;
use Ssdev\Headless\Setup\SetupHint;
use Ssdev\Headless\Setup\SetupPhase;
use Ssdev\Headless\Setup\SetupProgress;
use Ssdev\Headless\Tests\Fixtures\Features\FakeModule;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

use function Pest\Laravel\artisan;

it('installs the chosen modules, migrates and builds', function () {
    $files = fixtureProject();
    Process::fake();

    artisan('headless:setup:run', ['--features' => 'roles,crm', '--force' => true])->assertSuccessful();

    expect($files->get('config/headless.php'))->toContain("'roles',")->toContain("'crm',")
        ->and($files->get('vite.config.ts'))->toContain('headless(')
        ->and(Permission::where('name', 'roles.manage')->exists())->toBeTrue()
        ->and(app(SetupProgress::class)->current())->toMatchArray(['status' => 'done', 'phase' => 'frontend', 'features' => ['roles', 'crm'], 'error' => null]);

    Process::assertRan('npm run build');
});

it('leaves changed files alone and says what to do by hand', function () {
    $files = fixtureProject();
    Process::fake();

    artisan('headless:setup:run')->assertSuccessful();

    expect($files->exists('vite.config.js'))->toBeTrue()
        ->and(implode(' ', app(SetupProgress::class)->current()['manual_steps']))->toContain('Vite config');
});

it('finishes with a step to do by hand when the frontend cannot be built', function () {
    fixtureProject();
    Process::fake(['npm*' => Process::result(exitCode: 1), '*' => Process::result()]);

    artisan('headless:setup:run', ['--force' => true])->assertSuccessful();

    expect(app(SetupProgress::class)->current())->toMatchArray(['status' => 'done', 'error' => null])
        ->and(app(SetupProgress::class)->current()['manual_steps'])->toContain('Build the frontend: run npm install and npm run build in the project.');
});

it('reports a package that cannot be installed', function () {
    fixtureProject();
    useFeatures([new FakeModule('fake', packages: ['acme/missing' => '^1.0'])]);
    $this->mock(Composer::class, function ($composer) {
        $composer->shouldReceive('setWorkingPath')->andReturnSelf();
        $composer->shouldReceive('requirePackages')->andReturnFalse();
    });

    expect(fn () => artisan('headless:setup:run', ['--features' => 'fake'])->run())->toThrow(RuntimeException::class)
        ->and(app(SetupProgress::class)->current())->toMatchArray(['status' => 'failed', 'phase' => 'files'])
        ->and(app(SetupProgress::class)->current()['error'])->toContain('composer require acme/missing');
});

it('knows whether the background process is alive', function () {
    $directory = fixtureProject()->path('storage');
    $process = new SetupProgress($directory, new Filesystem);
    $page = new SetupProgress($directory, new Filesystem);

    $process->begin(['crm']);
    $process->enter(SetupPhase::Database);

    expect($page->current())->toMatchArray(['status' => 'running', 'phase' => 'database'])
        ->and($page->reserve(['shop']))->toBeFalse();

    // Letting go of the object closes its lock, as the end of a process does.
    unset($process);

    expect($page->current())->toMatchArray(['status' => 'failed', 'error' => 'The background process stopped before it was done.']);
});

it('announces exactly the files the install steps ask about', function (array $contents) {
    $files = fixtureProject();

    foreach ($contents as $path => $content) {
        $files->put($path, $content);
    }

    Process::fake();
    $announced = (new ReplaceableFiles($files))->all();
    $asked = [];
    app(Installer::class)->run(new InstallContext($files, [new ShopModule], function (string $path) use (&$asked) {
        $asked[] = $path;

        return true;
    }));

    expect($announced)->toEqualCanonicalizing($asked)
        ->and((new ReplaceableFiles($files))->all())->toBe([]);
})->with([
    'a fresh project' => [[]],
    'a project with its own frontend' => [[
        'vite.config.ts' => 'export default {}',
        'resources/js/app.ts' => 'start()',
        'resources/js/app.js' => 'start()',
        'app/Http/Middleware/HandleInertiaRequests.php' => '<?php',
    ]],
]);

it('tells about the page after composer require until the package is set up', function () {
    $files = fixtureProject();
    $hint = function (string $command): string {
        $output = new BufferedOutput;
        app(SetupHint::class)->handle(new CommandFinished($command, new ArrayInput([]), $output, 0));

        return $output->fetch();
    };

    expect($hint('package:discover'))->toContain('/ssdev-headless')
        ->and($hint('migrate'))->toBe('');

    $files->put('config/headless.php', '<?php return [];');

    expect($hint('package:discover'))->toBe('');
});
