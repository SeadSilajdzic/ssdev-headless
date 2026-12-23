<?php

use Inertia\Inertia;
use Ssdev\Headless\Features\Teams\Team;
use Ssdev\Headless\Features\Teams\TeamService;
use Symfony\Component\HttpFoundation\Response;
use Workbench\App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertAuthenticatedAs;
use function Pest\Laravel\assertGuest;

it('refuses to delete an owner whose team has other members', function () {
    $owner = User::factory()->create();
    $team = app(TeamService::class)->create($owner, 'Research');
    $team->members()->attach(User::factory()->create());

    actingAs($owner)->delete(route('headless.account.destroy'), ['password' => 'password'])
        ->assertSessionHasErrors(['account' => __('headless::teams.errors.owns_teams')]);

    // Still signed in, or the reason would be lost on the way to the sign-in page.
    assertAuthenticatedAs($owner);
    expect(User::find($owner->id))->not->toBeNull();
});

it('deletes the solo teams of a deleted account', function () {
    $owner = User::factory()->create();
    app(TeamService::class)->create($owner, 'Solo');

    actingAs($owner)->delete(route('headless.account.destroy'), ['password' => 'password'])->assertRedirect('/');

    assertGuest();
    expect(User::withTrashed()->find($owner->id))->toBeNull()
        ->and(Team::count())->toBe(0);
});

it('leaves for the home page with a full visit, as it may not be an Inertia page', function () {
    actingAs(User::factory()->create())
        ->delete(route('headless.account.destroy'), ['password' => 'password'], ['X-Inertia' => 'true', 'X-Inertia-Version' => Inertia::getVersion()])
        ->assertStatus(Response::HTTP_CONFLICT)
        ->assertHeader('X-Inertia-Location', url('/'));
});
