<?php

use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Ssdev\Headless\Features\Users\AccessRevoker;
use Ssdev\Headless\Features\Users\Events\ImpersonationEnded;
use Ssdev\Headless\Features\Users\Events\ImpersonationStarted;
use Ssdev\Headless\Features\Users\UserBlockService;
use Ssdev\Headless\Support\Flash;
use Workbench\App\Models\User;

use function Pest\Laravel\assertGuest;
use function Pest\Laravel\delete;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

beforeEach(fn () => confirmPassword());

function supportAdmin(string ...$permissions): User
{
    return permittedUser('users.view', 'users.impersonate', ...$permissions);
}

/**
 * Signs in through the session rather than actingAs(), which would keep the admin signed in on every request.
 */
function signIn(User $user): void
{
    post(route('login.store'), ['email' => $user->email, 'password' => 'password'])->assertSessionHasNoErrors();
    nextRequest();
}

/**
 * The guard keeps its user between requests of one test; a real request reads it from the session.
 */
function nextRequest(): void
{
    Auth::forgetGuards();
}

function impersonate(User $actor, User $user): TestResponse
{
    signIn($actor);
    confirmPassword();
    $response = post(route('headless.users.impersonation.store', $user->id));
    nextRequest();

    return $response;
}

it('signs an admin in as a user and back', function () {
    Event::fake([ImpersonationStarted::class, ImpersonationEnded::class]);
    $admin = supportAdmin();
    $user = User::factory()->create(['name' => 'Grace Hopper']);

    impersonate($admin, $user)->assertRedirect(route('headless.dashboard'));

    get(route('headless.dashboard'))->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->where('auth.user.id', $user->id)
        ->where('auth.permissions', [])
        ->where('impersonation', ['name' => 'Grace Hopper', 'stopUrl' => route('headless.impersonation.destroy')]));
    nextRequest();
    delete(route('headless.impersonation.destroy'))->assertRedirect(route('headless.dashboard'))->assertSessionHas(Flash::SUCCESS);
    nextRequest();
    get(route('headless.dashboard'))->assertInertia(fn (AssertableInertia $page) => $page->where('auth.user.id', $admin->id)->where('impersonation', null));

    Event::assertDispatched(ImpersonationStarted::class, fn ($event) => $event->user->is($user) && $event->actor->is($admin));
    Event::assertDispatchedTimes(ImpersonationEnded::class, 1);
});

it('does not announce a sign-in of the user', function () {
    $user = User::factory()->create();
    $signedIn = [];
    Event::listen(Login::class, function (Login $event) use (&$signedIn) {
        $signedIn[] = $event->user->getAuthIdentifier();
    });

    impersonate($admin = supportAdmin(), $user);

    expect($signedIn)->toBe([$admin->id]);
});

it('carries no password confirmation over in either direction', function () {
    $user = supportAdmin();
    impersonate(supportAdmin(), $user);

    get(route('headless.users.index'))->assertRedirect(route('password.confirm'));
    nextRequest();
    get(route('headless.api-tokens.index'))->assertRedirect(route('password.confirm'));
    nextRequest();
    delete(route('headless.impersonation.destroy'));
    nextRequest();
    get(route('headless.users.index'))->assertRedirect(route('password.confirm'));
});

it('refuses users the admin may not become', function (Closure $target) {
    $admin = supportAdmin();

    impersonate($admin, $target($admin))->assertSessionHasErrors('user');

    get(route('headless.dashboard'))->assertInertia(fn (AssertableInertia $page) => $page->where('auth.user.id', $admin->id));
})->with([
    'themselves' => [fn (User $admin) => $admin],
    'a blocked user' => [fn () => User::factory()->create(['blocked_at' => now()])],
    'an invited user' => [fn () => User::factory()->create(['invited_at' => now()])],
    'a user with a permission the admin lacks' => [fn () => permittedUser('users.delete')],
]);

it('allows a user whose permissions the admin holds as well', function () {
    impersonate(supportAdmin('users.delete'), $user = permittedUser('users.delete'))->assertSessionHasNoErrors();

    get(route('headless.dashboard'))->assertInertia(fn (AssertableInertia $page) => $page->where('auth.user.id', $user->id));
});

it('needs users.impersonate', function () {
    $user = User::factory()->create();
    impersonate(permittedUser('users.view'), $user)->assertForbidden();

    get(route('headless.users.show', $user->id))->assertInertia(fn (AssertableInertia $page) => $page->where('can.impersonate', false));
});

it('refuses to impersonate from within an impersonation', function () {
    $second = supportAdmin();
    impersonate(supportAdmin(), $second);
    $other = User::factory()->create();

    confirmPassword();
    post(route('headless.users.impersonation.store', $other->id))->assertSessionHasErrors('user');
});

it('ends once the admin loses access', function (Closure $loseAccess) {
    $admin = supportAdmin();
    impersonate($admin, User::factory()->create());

    $loseAccess($admin->fresh());

    get(route('headless.dashboard'))->assertRedirect(route('login'))->assertSessionHasErrors('email');
    nextRequest();
    assertGuest();
})->with([
    'blocked' => [fn (User $admin) => app(UserBlockService::class)->block(User::factory()->create(), $admin)],
    'permission taken away' => [fn (User $admin) => $admin->revokePermissionTo('users.impersonate')],
    'password changed' => [fn (User $admin) => $admin->forceFill(['password' => 'another-password'])->save()],
    'signed out everywhere' => [fn (User $admin) => app(AccessRevoker::class)->endSessions($admin)],
    'deleted' => [fn (User $admin) => $admin->delete()],
]);

it('logs out of both accounts and leaves the user\'s other devices alone', function () {
    $user = User::factory()->create(['remember_token' => 'their-devices']);
    impersonate(supportAdmin(), $user);

    post(route('logout'))->assertRedirect(route('login'));
    nextRequest();

    assertGuest();
    expect($user->fresh()->remember_token)->toBe('their-devices');
});

it('answers 404 when there is nothing to return to', function () {
    signIn(User::factory()->create());

    delete(route('headless.impersonation.destroy'))->assertNotFound();
});
