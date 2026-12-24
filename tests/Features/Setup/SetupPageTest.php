<?php

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Testing\TestResponse;
use Ssdev\Headless\Features\FeatureCatalog;
use Ssdev\Headless\Features\FeatureModule;
use Ssdev\Headless\Setup\SetupAccess;
use Ssdev\Headless\Setup\SetupProgress;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\withHeaders;
use function Pest\Laravel\withServerVariables;

beforeEach(function () {
    fixtureProject();
    Process::fake();
});

function startSetup(array $features = ['crm'], ?string $token = null): TestResponse
{
    return postJson('/ssdev-headless', ['features' => $features, 'replace_files' => true], [SetupAccess::TOKEN_HEADER => $token ?? app(SetupAccess::class)->token()]);
}

it('lists every module without needing a session or a database', function () {
    config(['session.driver' => 'database', 'session.table' => 'missing']);

    $setup = get('/ssdev-headless')->assertOk()->viewData('setup');

    expect(array_column($setup['modules'], 'key'))->toBe(array_map(fn (FeatureModule $module) => $module->key(), app(FeatureCatalog::class)->modules()))
        ->and($setup['coreInstalled'])->toBeFalse()
        ->and($setup['replaceableFiles'])->toBe(['vite.config.js']);
});

it('suggests only modules that exist and gives a reason', function () {
    $modules = collect(app(FeatureCatalog::class)->modules())->keyBy(fn (FeatureModule $module) => $module->key());

    foreach ($modules as $module) {
        expect($module->description())->not->toBeEmpty();

        foreach ($module->companions() as $key => $reason) {
            expect($modules->has($key))->toBeTrue()->and($reason)->not->toBeEmpty();
        }
    }

    expect($modules['two-factor']->companions())->toHaveKey('users');
});

it('answers only the computer it runs on', function (string $address, bool $allowed) {
    withServerVariables(['REMOTE_ADDR' => $address])->get('/ssdev-headless')->assertStatus($allowed ? 200 : 404);
})->with([
    ['127.0.0.1', true],
    ['::1', true],
    ['192.168.1.20', false],
    ['203.0.113.5', false],
]);

it('answers only local host names', function (string $host, int $status) {
    config(['app.url' => 'http://shop.localdev']);

    get("http://{$host}/ssdev-headless")->assertStatus($status);
})->with([
    ['localhost:8000', 200],
    ['my-app.test', 200],
    ['shop.localdev', 200],
    ['evil.example', 404],
    ['localhost.evil.example', 404],
]);

it('stays closed behind a tunnel or a proxy', function (string $header) {
    withHeaders([$header => '203.0.113.5'])->get('/ssdev-headless')->assertNotFound();
})->with(['X-Forwarded-For', 'X-Forwarded-Host', 'X-Real-IP', 'Forwarded']);

it('can be turned off', function () {
    config(['headless.setup.enabled' => false]);

    get('/ssdev-headless')->assertNotFound();
});

it('starts the installation in the background', function () {
    startSetup(['two-factor', 'users'])->assertAccepted()->assertJson(['status' => 'running', 'features' => ['two-factor', 'users']]);

    Process::assertRan(fn ($process) => str_contains($process->command, 'headless:setup:run')
        && str_contains($process->command, '--features=two-factor,users')
        && str_contains($process->command, '--force'));
});

it('does not start without the token of the page', function () {
    startSetup(token: 'wrong')->assertForbidden();

    Process::assertNothingRan();
});

it('rejects modules it does not know', function () {
    startSetup(['crm', 'nope & calc'])->assertUnprocessable()->assertJsonValidationErrorFor('features.1');

    Process::assertNothingRan();
});

it('runs one installation at a time', function () {
    startSetup(['crm'])->assertAccepted();
    startSetup(['shop'])->assertConflict()->assertJson(['features' => ['crm']]);
});

it('notices a background process that never started', function () {
    startSetup();
    $this->travel(31)->seconds();

    getJson('/ssdev-headless/progress')->assertOk()->assertJson(['status' => 'failed', 'error' => 'The background process did not start.']);
    startSetup()->assertAccepted();
});

it('shows the end of the log without terminal colors', function () {
    File::ensureDirectoryExists(dirname(app(SetupProgress::class)->logPath()));
    File::put(app(SetupProgress::class)->logPath(), "\e[32mbuilt\e[39m in 2s\r\n");

    getJson('/ssdev-headless/progress')->assertJson(['status' => 'idle', 'log' => 'built in 2s']);
});

it('says so at once when the background process cannot be started', function () {
    Process::fake(fn () => throw new RuntimeException('Processes are disabled.'));

    startSetup()->assertAccepted()->assertJson(['status' => 'failed', 'error' => 'The background process could not be started. Processes are disabled.']);
});
