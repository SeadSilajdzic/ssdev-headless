<?php

use Illuminate\Contracts\Session\Session;
use Ssdev\Headless\Features\Teams\TeamService;
use Ssdev\Headless\Features\Users\ImpersonationService;
use Workbench\App\Models\User;

it('counts the permissions a user holds in any team, not only the current one', function () {
    $admin = permittedUser('users.view', 'users.impersonate');
    $member = User::factory()->create();
    $team = app(TeamService::class)->create($member, 'Analytics');
    $member->roles()->attach(makeRole('Team deleters', ['users.delete'])->getKey(), ['team_id' => $team->getKey()]);
    app(TeamService::class)->create($member, 'Current');

    $impersonation = app(ImpersonationService::class);

    expect($impersonation->allows($admin, $member->fresh(), app(Session::class)))->toBeFalse()
        ->and($impersonation->allows($admin, User::factory()->create(), app(Session::class)))->toBeTrue();
});
