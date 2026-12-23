<?php

namespace Ssdev\Headless\Features\Roles;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Auth\User;
use Spatie\Permission\Models\Role;
use Ssdev\Headless\Features\Roles\Events\RoleAssigned;
use Ssdev\Headless\Features\Roles\Events\RoleRevoked;
use Ssdev\Headless\Permissions\GlobalAssignments;

final class RoleAssignmentService
{
    public function __construct(
        private RoleService $roles,
        private RoleGuard $guard,
        private GlobalAssignments $assignments,
        private ConnectionInterface $database,
        private Dispatcher $events,
    ) {}

    public function assign(User $actor, Role $role, User $user): void
    {
        $this->roles->ensureManageable($actor, $role);

        $this->attach($role, $user, $actor);
    }

    /**
     * For trusted callers such as the console, where no signed-in user hands the role out.
     */
    public function assignWithoutActor(Role $role, User $user): void
    {
        $this->attach($role, $user, null);
    }

    public function revoke(User $actor, Role $role, User $user): void
    {
        $this->roles->ensureManageable($actor, $role);

        $revoked = $this->database->transaction(function () use ($role, $user): int {
            $this->roles->ensureManagersRemain($role, leaving: $user);

            return $this->roles->keepingUserManagers(fn (): int => $this->guard->members($role)->detach($user->getKey()));
        });

        if ($revoked > 0) {
            $this->events->dispatch(new RoleRevoked($role, $user, $actor));
        }
    }

    public function isMember(Role $role, User $user): bool
    {
        return $this->guard->members($role)->whereKey($user->getKey())->exists();
    }

    private function attach(Role $role, User $user, ?User $actor): void
    {
        if ($this->isMember($role, $user)) {
            return;
        }

        try {
            // The savepoint keeps an outer PostgreSQL transaction usable when a parallel request added the member first.
            // On the user's connection, as a tenant's owner may live in a database of its own.
            $user->getConnection()->transaction(fn () => $this->guard->members($role)->attach($user->getKey(), $this->assignments->pivot()));
        } catch (UniqueConstraintViolationException) {
            return;
        }

        $this->events->dispatch(new RoleAssigned($role, $user, $actor));
    }
}
