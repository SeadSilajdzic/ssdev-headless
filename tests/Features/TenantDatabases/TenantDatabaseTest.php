<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Ssdev\Headless\Features\Teams\TeamService;
use Ssdev\Headless\Features\Tenancy\Events\TenantDeleting;
use Ssdev\Headless\Features\Tenancy\Http\Resources\TenantResource;
use Ssdev\Headless\Features\Tenancy\Tenant;
use Ssdev\Headless\Features\Tenancy\TenantDatabases;
use Ssdev\Headless\Features\Tenancy\TenantDeletionService;
use Ssdev\Headless\Features\Tenancy\TenantOwnerService;
use Ssdev\Headless\Features\Users\InvitationRateLimit;
use Ssdev\Headless\Features\Users\UserPermission;
use Workbench\App\Jobs\RecordTenant;
use Workbench\App\Models\Note;
use Workbench\App\Models\TenantUser;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\artisan;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

beforeEach(fn () => Notification::fake());

function ownerOf(Tenant $tenant): TenantUser
{
    $owner = app(TenantOwnerService::class)->owner($tenant);

    return $owner instanceof TenantUser ? $owner : throw new LogicException('No owner.');
}

/**
 * The owner as they are once they accepted the invitation, with the password "password".
 */
function activeOwnerOf(Tenant $tenant): TenantUser
{
    $owner = ownerOf($tenant);
    $owner->forceFill(['email_verified_at' => now(), 'password' => 'password'])->save();

    return $owner;
}

function tenantDatabaseExists(string $name): bool
{
    // A connection of its own, as the test transaction keeps seeing the databases it started with on MySQL.
    config(['database.connections.lookup' => config('database.connections.'.config('database.default'))]);
    $connection = DB::connection('lookup');

    return match ($connection->getDriverName()) {
        'sqlite' => file_exists($name),
        'pgsql' => $connection->table('pg_database')->where('datname', $name)->exists(),
        default => $connection->table('information_schema.schemata')->where('schema_name', $name)->exists(),
    };
}

it('creates a tenant in a database of its own, with its owner in charge', function () {
    $central = config('database.default');
    $tenant = ownedTenant('acme');
    $owner = ownerOf($tenant);

    expect($tenant->hasOwnDatabase())->toBeTrue()
        ->and(DB::table('users')->where('email', 'owner@acme.test')->exists())->toBeFalse()
        ->and($tenant->execute(fn () => DB::table('users')->pluck('email')->all()))->toBe(['owner@acme.test'])
        ->and($tenant->execute(function () use ($owner): array {
            actingAs($owner);

            return [$owner->can(UserPermission::Delete->value), $owner->can('tenants.manage')];
        }))->toBe([true, false])
        ->and(config('database.default'))->toBe($central);
});

it('keeps accounts, tokens and sessions of tenants with the same ids apart', function () {
    useDatabaseSessions();
    $acme = ownedTenant('acme');
    $globex = ownedTenant('globex');
    $ada = activeOwnerOf($acme);
    $grace = activeOwnerOf($globex);
    expect($ada->getKey())->toBe($grace->getKey());

    $token = $ada->createToken('cli')->plainTextToken;
    $this->withToken($token)->getJson(tenantUrl($acme, 'api/v1/me'))->assertOk()->assertJsonPath('data.email', 'owner@acme.test');
    Auth::forgetGuards();
    $this->withToken($token)->getJson(tenantUrl($globex, 'api/v1/me'))->assertUnauthorized();
    Auth::forgetGuards();
    $this->flushHeaders();

    post(tenantUrl($globex, 'login'), ['email' => 'owner@acme.test', 'password' => 'password'])->assertSessionHasErrors('email');
    post(tenantUrl($globex, 'login'), ['email' => 'owner@globex.test', 'password' => 'password'])->assertSessionHasNoErrors();

    Tenant::forgetCurrent();
    $sessions = fn () => DB::table('sessions')->where('user_id', $grace->getKey())->count();
    expect($globex->execute($sessions))->toBe(1)
        ->and($acme->execute($sessions))->toBe(0)
        ->and($sessions())->toBe(0);
});

it('saves a model to the database it came from, whatever tenant is current', function () {
    $acme = ownedTenant('acme');
    $globex = ownedTenant('globex');
    $note = $acme->execute(fn () => Note::query()->create(['title' => 'Acme']));
    $globex->execute(fn () => Note::query()->create(['title' => 'Globex']));

    $globex->execute(fn () => $note->forceFill(['title' => 'Changed'])->save());

    expect($acme->execute(fn () => Note::query()->pluck('title')->all()))->toBe(['Changed'])
        ->and($globex->execute(fn () => Note::query()->pluck('title')->all()))->toBe(['Globex'])
        ->and(DB::table('notes')->count())->toBe(0);
});

it('reads permissions of teams from the tenant\'s database', function () {
    $acme = ownedTenant('acme');
    $admin = TenantUser::factory()->create();
    // The first central account shares its id with the tenant's first member but holds a permission there.
    $admin->givePermissionTo(UserPermission::Delete->value);

    $can = $acme->execute(function () use ($admin): bool {
        $member = TenantUser::factory()->create();
        $member->forceFill(['id' => $admin->getKey() + 100])->save();
        app(TeamService::class)->create($member, 'Research');
        actingAs($member);

        return $member->can(UserPermission::Delete->value);
    });

    expect($can)->toBeFalse();
});

it('limits invitations per tenant although account ids repeat', function () {
    $acme = ownedTenant('acme');
    $globex = ownedTenant('globex');
    $key = function (Tenant $tenant): string {
        $request = Request::create('/');
        $request->setUserResolver(fn () => ownerOf($tenant));

        return $tenant->execute(fn (): string => RateLimiter::limiter(InvitationRateLimit::NAME)($request)->key);
    };

    expect($key($acme))->not->toBe($key($globex));
});

it('keeps reset tokens and queued jobs central', function () {
    config(['queue.default' => 'database']);
    RecordTenant::$seen = [];
    $acme = ownedTenant('acme');
    $globex = ownedTenant('globex');
    $owner = ownerOf($acme);

    $token = $acme->execute(fn () => Password::broker()->createToken($owner));
    expect($acme->execute(fn () => Password::broker()->tokenExists($owner, $token)))->toBeTrue()
        ->and($globex->execute(fn () => Password::broker()->tokenExists(ownerOf($globex), $token)))->toBeFalse();

    $acme->execute(fn () => RecordTenant::dispatch());
    expect(DB::table('jobs')->count())->toBe(1);
    artisan('queue:work', ['connection' => 'database', '--once' => true]);
    expect(RecordTenant::$seen)->toBe([[$acme->id, 'http://acme.localhost/login']]);
});

it('shows owners on the central panel', function () {
    $tenant = ownedTenant('acme');
    activeOwnerOf($tenant);

    expect(TenantResource::make($tenant->fresh())->resolve(request())['owner'])->toBe(['email' => 'owner@acme.test', 'accepted' => true]);
});

it('removes everything when a tenant cannot be set up', function () {
    $directory = sys_get_temp_dir().'/headless-broken-'.bin2hex(random_bytes(4));
    mkdir($directory);
    file_put_contents($directory.'/2099_01_01_000000_broken.php', '<?php return new class extends Illuminate\Database\Migrations\Migration { public function up(): void { throw new RuntimeException("broken migration"); } };');
    config(['headless.tenancy.migration_paths' => [...config('headless.tenancy.migration_paths'), $directory]]);
    $central = config('database.default');
    $names = [];
    Tenant::updated(function (Tenant $tenant) use (&$names) {
        $names[] = $tenant->database;
    });

    try {
        expect(fn () => ownedTenant('acme'))->toThrow(RuntimeException::class, 'broken migration');
    } finally {
        unlink($directory.'/2099_01_01_000000_broken.php');
        rmdir($directory);
    }

    expect(Tenant::query()->count())->toBe(0)
        ->and($names)->toHaveCount(1)
        ->and(tenantDatabaseExists($names[0]))->toBeFalse()
        ->and(config('database.default'))->toBe($central);
});

it('never takes over a database that already exists', function () {
    $tenant = makeTenant('acme');
    app(TenantDatabases::class)->create($tenant);
    $tenant->execute(fn () => Note::query()->create(['title' => 'Kept']));

    expect(fn () => app(TenantDatabases::class)->create($tenant))->toThrow(Exception::class)
        ->and($tenant->execute(fn () => Note::query()->count()))->toBe(1);
});

it('drops the database with the tenant and leaves the others', function () {
    $acme = ownedTenant('acme');
    $globex = ownedTenant('globex');
    $database = (string) $acme->database;
    $seen = null;
    Event::listen(TenantDeleting::class, function () use (&$seen) {
        $seen = DB::table('users')->value('email');
    });

    app(TenantDeletionService::class)->delete(TenantUser::factory()->create(), $acme);

    expect($seen)->toBe('owner@acme.test')
        ->and(tenantDatabaseExists($database))->toBeFalse()
        ->and(Tenant::query()->pluck('subdomain')->all())->toBe(['globex'])
        ->and(ownerOf($globex)->getAttribute('email'))->toBe('owner@globex.test');
});

it('migrates and syncs permissions in every tenant database', function () {
    $acme = ownedTenant('acme');
    config(['headless.tenancy.separate_databases' => false]);
    ownedTenant('shared');
    $acme->execute(function (): void {
        Schema::drop('notes');
        DB::table('migrations')->where('migration', 'like', '%create_notes_table')->delete();
        DB::table('permissions')->where('name', UserPermission::Impersonate->value)->delete();
    });

    artisan('headless:tenants:migrate')->expectsOutputToContain('Migrated [acme]')->doesntExpectOutputToContain('shared')->assertSuccessful();

    expect($acme->execute(fn () => Schema::hasTable('notes')))->toBeTrue()
        ->and($acme->execute(fn () => DB::table('permissions')->where('name', UserPermission::Impersonate->value)->exists()))->toBeTrue();
});

it('goes on with the other tenants when one cannot be migrated', function () {
    $broken = makeTenant('broken');
    $missing = config('database.connections.'.config('database.default').'.driver') === 'sqlite' ? '/nope/missing.sqlite' : 'headless_missing_database';
    DB::table('tenants')->where('id', $broken->id)->update(['database' => $missing]);
    ownedTenant('acme');

    artisan('headless:tenants:migrate')->expectsOutputToContain('Migrated [acme]')->expectsOutputToContain('Not migrated: broken')->assertFailed();
});

it('leaves tenants created before the option in the shared database', function () {
    config(['headless.tenancy.separate_databases' => false]);
    $shared = ownedTenant('shared');
    config(['headless.tenancy.separate_databases' => true]);
    activeOwnerOf($shared);

    get(tenantUrl($shared, 'login'))->assertOk();
    post(tenantUrl($shared, 'login'), ['email' => 'owner@shared.test', 'password' => 'password'])->assertSessionHasNoErrors();

    expect($shared->hasOwnDatabase())->toBeFalse()
        ->and(DB::table('users')->where('tenant_id', $shared->id)->count())->toBe(1);
});
