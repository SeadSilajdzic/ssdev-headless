<?php

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia;
use Laravel\Fortify\Fortify;
use Laravel\Sanctum\Sanctum;
use PragmaRX\Google2FA\Google2FA;
use Spatie\Permission\Models\Role;
use Ssdev\Headless\Api\ApiRoutes;
use Ssdev\Headless\Features\Booking\Provider;
use Ssdev\Headless\Features\Booking\ProviderService;
use Ssdev\Headless\Features\Booking\Service;
use Ssdev\Headless\Features\Cms\Entry;
use Ssdev\Headless\Features\Cms\EntryService;
use Ssdev\Headless\Features\Cms\EntryType;
use Ssdev\Headless\Features\Crm\Deal;
use Ssdev\Headless\Features\Crm\DealService;
use Ssdev\Headless\Features\Crm\Stage;
use Ssdev\Headless\Features\Crm\StageRepository;
use Ssdev\Headless\Features\Crm\StageType;
use Ssdev\Headless\Features\FeatureModule;
use Ssdev\Headless\Features\FeatureRegistry;
use Ssdev\Headless\Features\Shop\Product;
use Ssdev\Headless\Features\Shop\ProductService;
use Ssdev\Headless\Features\Shop\ShippingMethod;
use Ssdev\Headless\Features\Tenancy\Tenant;
use Ssdev\Headless\Features\Tenancy\TenantPermission;
use Ssdev\Headless\Features\Tenancy\TenantService;
use Ssdev\Headless\Features\TwoFactor\TwoFactorService;
use Ssdev\Headless\Installation\InstallContext;
use Ssdev\Headless\Installation\ProjectFiles;
use Ssdev\Headless\Permissions\HeadlessPermission;
use Ssdev\Headless\Permissions\PermissionRegistry;
use Ssdev\Headless\Permissions\PermissionSynchronizer;
use Ssdev\Headless\Setup\SetupProgress;
use Ssdev\Headless\Tests\Fixtures\Permissions\FakePermission;
use Ssdev\Headless\Tests\Support\AllFeaturesTestCase;
use Ssdev\Headless\Tests\Support\BookingTestCase;
use Ssdev\Headless\Tests\Support\CmsTestCase;
use Ssdev\Headless\Tests\Support\CrmTestCase;
use Ssdev\Headless\Tests\Support\FixtureProject;
use Ssdev\Headless\Tests\Support\RolesTestCase;
use Ssdev\Headless\Tests\Support\SetupPageTestCase;
use Ssdev\Headless\Tests\Support\ShopTestCase;
use Ssdev\Headless\Tests\Support\TeamsRolesTestCase;
use Ssdev\Headless\Tests\Support\TeamsTestCase;
use Ssdev\Headless\Tests\Support\TeamsUsersTestCase;
use Ssdev\Headless\Tests\Support\TenancyRolesTestCase;
use Ssdev\Headless\Tests\Support\TenancyTeamsTestCase;
use Ssdev\Headless\Tests\Support\TenancyTeamsUsersTestCase;
use Ssdev\Headless\Tests\Support\TenancyTestCase;
use Ssdev\Headless\Tests\Support\TenantDatabasesTestCase;
use Ssdev\Headless\Tests\Support\TwoFactorTestCase;
use Ssdev\Headless\Tests\Support\UsersRolesTestCase;
use Ssdev\Headless\Tests\Support\UsersTestCase;
use Ssdev\Headless\Tests\TestCase;
use Workbench\App\Models\TenantUser;
use Workbench\App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\withSession;

uses(TestCase::class, RefreshDatabase::class)
    ->afterEach(fn () => FixtureProject::cleanup())
    ->in('Feature', 'Unit');

uses(TwoFactorTestCase::class, RefreshDatabase::class)->in('Features/TwoFactor');

uses(RolesTestCase::class, RefreshDatabase::class)->in('Features/Roles');

uses(UsersTestCase::class, RefreshDatabase::class)->in('Features/Users');

uses(UsersRolesTestCase::class, RefreshDatabase::class)->in('Features/UsersRoles');

uses(TeamsTestCase::class, RefreshDatabase::class)->in('Features/Teams');

uses(TeamsRolesTestCase::class, RefreshDatabase::class)->in('Features/TeamsRoles');

uses(TeamsUsersTestCase::class, RefreshDatabase::class)->in('Features/TeamsUsers');

uses(TenancyTestCase::class, RefreshDatabase::class)->in('Features/Tenancy');

uses(TenancyTeamsTestCase::class, RefreshDatabase::class)->in('Features/TenancyTeams');

uses(TenancyRolesTestCase::class, RefreshDatabase::class)->in('Features/TenancyRoles');

uses(TenancyTeamsUsersTestCase::class, RefreshDatabase::class)->in('Features/TenancyTeamsUsers');

uses(CrmTestCase::class, RefreshDatabase::class)->in('Features/Crm');

uses(BookingTestCase::class, RefreshDatabase::class)->in('Features/Booking');
uses(ShopTestCase::class, RefreshDatabase::class)->in('Features/Shop');
uses(CmsTestCase::class, RefreshDatabase::class)->in('Features/Cms');

uses(SetupPageTestCase::class, RefreshDatabase::class)
    ->beforeEach(fn () => app()->instance(SetupProgress::class, new SetupProgress(FixtureProject::create()->path('storage'), new Filesystem)))
    ->afterEach(fn () => FixtureProject::cleanup())
    ->in('Features/Setup');

uses(AllFeaturesTestCase::class, RefreshDatabase::class)->in('Features/AllFeatures');

uses(TenantDatabasesTestCase::class, RefreshDatabase::class)->in('Features/TenantDatabases');

function headlessPage(string $name): string
{
    expect(file_exists(__DIR__."/../resources/js/pages/{$name}.vue"))->toBeTrue("Missing page resources/js/pages/{$name}.vue");

    return 'Headless/'.$name;
}

function fixtureProject(): ProjectFiles
{
    $files = FixtureProject::create();
    app()->instance(ProjectFiles::class, $files);

    return $files;
}

/**
 * @param  list<FeatureModule>  $features
 */
function installContext(ProjectFiles $files, array $features = [], bool $overwrite = false): InstallContext
{
    return new InstallContext($files, $features, fn (string $path) => $overwrite);
}

/**
 * @param  list<FeatureModule>  $available
 * @param  list<string>  $enabled
 */
function useFeatures(array $available, array $enabled = []): void
{
    app()->instance(FeatureRegistry::class, new FeatureRegistry($available, $enabled));
}

function currentOtp(User $user): string
{
    return app(Google2FA::class)->getCurrentOtp(Fortify::currentEncrypter()->decrypt($user->two_factor_secret));
}

function enabledTwoFactorUser(bool $confirmed = true): User
{
    $user = User::factory()->create();
    $twoFactor = app(TwoFactorService::class);
    $twoFactor->enable($user);

    if ($confirmed) {
        $twoFactor->confirm($user, currentOtp($user));
        // Confirming used up the current code; tests start with it unused.
        Cache::flush();
    }

    return $user->fresh();
}

/**
 * The contracts package resolves its folder with base_path(), which points into Testbench's skeleton under vendor/.
 */
function packageSnapshotDirectory(): string
{
    $packageRoot = str_replace('\\', '/', dirname(__DIR__));
    $basePath = str_replace('\\', '/', (string) realpath(base_path()));
    $depth = substr_count(trim(substr($basePath, strlen($packageRoot)), '/'), '/') + 1;

    return str_repeat('../', $depth).'tests/snapshots/api';
}

const FIREFOX_ON_WINDOWS = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:130.0) Gecko/20100101 Firefox/130.0';

function insertSession(string $id, User $user, ?string $ip = '10.0.0.1', ?string $userAgent = FIREFOX_ON_WINDOWS): void
{
    DB::table('sessions')->insert(['id' => $id, 'user_id' => $user->id, 'ip_address' => $ip, 'user_agent' => $userAgent, 'payload' => '', 'last_activity' => time()]);
}

function useDatabaseSessions(): void
{
    config(['session.driver' => 'database']);
    app('session')->forgetDrivers();
    app()->forgetInstance('session.store');
}

function expectNoSensitiveProps(TestResponse $response, Model $user): void
{
    $props = $response->viewData('page')['props'];
    expect(json_encode($props, JSON_THROW_ON_ERROR))->not->toContain(json_encode($user->getAuthPassword(), JSON_THROW_ON_ERROR));

    // Translation keys such as "auth.fields.password" are labels, not data.
    unset($props['headless']['translations']);
    $data = json_encode($props, JSON_THROW_ON_ERROR);

    foreach (['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'] as $key) {
        expect($data)->not->toContain("\"{$key}\"");
    }
}

/**
 * @param  class-string<HeadlessPermission>  ...$enums
 */
/**
 * A user who manages roles directly (not through a role), plus the given report permissions.
 *
 * @param  list<string>  $permissions
 */
function roleManager(array $permissions = []): User
{
    usePermissions(FakePermission::class);
    app(PermissionSynchronizer::class)->sync();

    $user = User::factory()->create();
    $user->givePermissionTo(['roles.view', 'roles.manage', ...$permissions]);

    return $user;
}

/**
 * @return list<string>
 */
function navigationKeys(User $user): array
{
    $keys = [];

    actingAs($user)->get(route('headless.dashboard'))->assertInertia(function (AssertableInertia $page) use (&$keys) {
        $keys = collect($page->toArray()['props']['headless']['navigation'])->flatMap(fn (array $section) => array_column($section['items'], 'key'))->all();
    });

    return $keys;
}

/**
 * A user who holds the given permissions directly, after the registered permissions were synced.
 */
function permittedUser(string ...$permissions): User
{
    app(PermissionSynchronizer::class)->sync();

    $user = User::factory()->create();
    $user->givePermissionTo($permissions);

    return $user;
}

/**
 * The roles and users pages ask for the password first, as the API tokens page does.
 */
function confirmPassword(): void
{
    withSession(['auth.password_confirmed_at' => time()]);
}

function crmUser(string ...$permissions): User
{
    return permittedUser('crm.view', ...$permissions);
}

function crmAdmin(): User
{
    return crmUser('crm.edit', 'crm.delete', 'crm.settings');
}

/**
 * @param  array<string, mixed>  $fields
 */
function makeDeal(array $fields = [], ?int $stageId = null): Deal
{
    return app(DealService::class)->create(['title' => 'Website', 'amount' => '1200.50', ...$fields], $stageId);
}

function stageOf(StageType $type): Stage
{
    return app(StageRepository::class)->all()->firstOrFail('type', $type);
}

function bookingAdmin(): User
{
    return permittedUser('booking.view', 'booking.edit', 'booking.delete', 'booking.settings');
}

/**
 * @param  array<string, mixed>  $fields
 */
function makeService(array $fields = []): Service
{
    return Service::query()->create(['name' => 'Haircut', 'duration_minutes' => 60, 'price' => '25.00', ...$fields]);
}

/**
 * Someone who works from 09:00 to 12:00 every day.
 *
 * @param  array<string, mixed>  $fields
 */
function makeProvider(Service $service, array $fields = []): Provider
{
    $hours = array_map(fn (int $weekday) => ['weekday' => $weekday, 'starts_at' => '09:00', 'ends_at' => '12:00'], range(1, 7));

    return app(ProviderService::class)->save(new Provider, ['name' => 'Ana', 'is_active' => true, ...$fields], [$service->id], $hours);
}

function usersAdmin(): User
{
    return permittedUser('users.view', 'users.create', 'users.update', 'users.block', 'users.delete');
}

/**
 * @param  list<string>  $permissions
 */
function makeRole(string $name, array $permissions, ?User $member = null): Role
{
    // Like RoleService: through query() Spatie does not stamp the current team on the definition, so it stays global.
    $role = Role::query()->create(['name' => $name, 'guard_name' => 'web']);
    $role->givePermissionTo($permissions);
    $member?->assignRole($role);

    return $role;
}

/**
 * @param  array<string, mixed>  $attributes
 */
function makeTenant(string $subdomain, array $attributes = []): Tenant
{
    return Tenant::query()->forceCreate(['name' => ucfirst($subdomain), 'subdomain' => $subdomain, ...$attributes]);
}

/**
 * @param  array<string, mixed>  $attributes
 */
function tenantUser(Tenant $tenant, array $attributes = []): TenantUser
{
    return $tenant->execute(fn (): TenantUser => TenantUser::factory()->create($attributes));
}

function tenantUrl(Tenant $tenant, string $path = ''): string
{
    return 'http://'.$tenant->subdomain.'.localhost/'.ltrim($path, '/');
}

function centralAdmin(TenantPermission ...$permissions): TenantUser
{
    app(PermissionSynchronizer::class)->sync();

    $admin = TenantUser::factory()->create();
    $admin->givePermissionTo(array_map(fn (TenantPermission $permission) => $permission->value, $permissions));

    return $admin;
}

function tenantsManager(): TenantUser
{
    return centralAdmin(TenantPermission::View, TenantPermission::Manage);
}

/**
 * A tenant created as the panel creates it, with an owner who has not accepted the invitation yet.
 */
function ownedTenant(string $subdomain): Tenant
{
    return app(TenantService::class)->create(TenantUser::factory()->create(), ucfirst($subdomain), $subdomain, "owner@{$subdomain}.test");
}

function failsOn(string $field): Closure
{
    return fn (ValidationException $exception) => expect($exception->errors())->toHaveKey($field);
}

function usePermissions(string ...$enums): void
{
    foreach ($enums as $enum) {
        app(PermissionRegistry::class)->register($enum);
    }
}

/**
 * Registers a route inside the package API group, with the same middleware as the package routes.
 *
 * @param  list<string>  $middleware
 */
function apiTestRoute(string $method, string $uri, Closure $action, array $middleware = []): void
{
    Route::prefix((string) config('headless.api.prefix'))
        ->middleware([...ApiRoutes::MIDDLEWARE, ...$middleware])
        ->{$method}($uri, $action);
}

/**
 * @param  list<string>  $abilities
 */
function apiAs(Authenticatable $user, array $abilities = ['*']): Authenticatable
{
    Sanctum::actingAs($user, $abilities);

    return $user;
}

function shopAdmin(): User
{
    return permittedUser('shop.view', 'shop.edit', 'shop.orders', 'shop.settings');
}

/**
 * @param  array<string, mixed>  $fields
 * @param  list<array<string, mixed>>  $variants
 */
function makeProduct(array $fields = [], array $variants = [['price' => '20.00', 'stock' => 5]]): Product
{
    return app(ProductService::class)->save(new Product, ['name' => 'Shirt', 'is_active' => true, ...$fields], $variants)->load('variants');
}

function makeShipping(array $fields = []): ShippingMethod
{
    return ShippingMethod::query()->create(['name' => 'Courier', 'price' => '5.00', 'is_active' => true, ...$fields]);
}

/**
 * @return array<string, mixed> what a customer fills in at checkout
 */
function checkoutFields(ShippingMethod $shipping, array $fields = []): array
{
    return ['name' => 'Ada Lovelace', 'email' => 'ada@example.com', 'address' => 'Main 1', 'postal_code' => '71000', 'city' => 'Sarajevo', 'country' => 'Bosnia', 'shipping_method_id' => $shipping->id, 'payment_method' => 'cash_on_delivery', ...$fields];
}

function cmsAdmin(): User
{
    return permittedUser('cms.view', 'cms.edit', 'cms.publish', 'cms.delete');
}

/**
 * @param  array<string, mixed>  $fields
 */
function makeEntry(EntryType $type, Authenticatable $author, array $fields = [], ?string $publishedAt = null): Entry
{
    $service = app(EntryService::class);
    $entry = $service->create($type, ['title' => 'About us', 'body' => 'Hello', ...$fields], $author);

    return $publishedAt === null ? $entry : $service->publish($entry, now()->parse($publishedAt));
}
