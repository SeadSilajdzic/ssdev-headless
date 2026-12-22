<?php

namespace Ssdev\Headless\Features\Users;

use Illuminate\Auth\SessionGuard;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Session\Session;
use Illuminate\Foundation\Auth\User;
use Illuminate\Validation\ValidationException;
use LogicException;
use Ssdev\Headless\Account\UserRepository;
use Ssdev\Headless\Features\Users\Events\ImpersonationEnded;
use Ssdev\Headless\Features\Users\Events\ImpersonationStarted;
use Ssdev\Headless\Permissions\AssignedPermissions;

/**
 * Lets an admin use the application as another user. Both switches start an empty session, so a confirmed password or
 * any other state of one account never carries over to the other.
 */
final class ImpersonationService
{
    private const SESSION_KEY = 'headless.impersonation';

    private const FINGERPRINT_HASH = 'sha256';

    public function __construct(
        private AuthFactory $auth,
        private Repository $config,
        private UserRepository $users,
        private AssignedPermissions $permissions,
        private Dispatcher $events,
    ) {}

    public function start(User $actor, User $user, Session $session): void
    {
        if (! $this->allows($actor, $user, $session)) {
            throw ValidationException::withMessages(['user' => __('headless::users.errors.not_impersonable')]);
        }

        $this->switchTo($user, $session);
        $session->put(self::SESSION_KEY, ['actor' => $actor->getKey(), 'fingerprint' => $this->fingerprint($actor)]);

        $this->events->dispatch(new ImpersonationStarted($user, $actor));
    }

    /**
     * Only active users who hold no permission the actor lacks, in any team, so impersonating never adds rights.
     */
    public function allows(User $actor, User $user, Session $session): bool
    {
        return ! $this->isActive($session)
            && ! $actor->is($user)
            && $actor->can(UserPermission::Impersonate->value)
            && UserStatus::of($user) === UserStatus::Active
            && collect($this->permissions->anywhere($user))->every(fn (string $permission): bool => $actor->can($permission));
    }

    public function isActive(Session $session): bool
    {
        return $session->has(self::SESSION_KEY);
    }

    /**
     * The admin behind the session, or null once they are blocked, lost the permission, changed their password or
     * were signed out everywhere.
     */
    public function actor(Session $session): ?User
    {
        $impersonation = $session->get(self::SESSION_KEY);
        $actor = is_array($impersonation) ? $this->users->find($impersonation['actor']) : null;

        if ($actor === null
            || ! hash_equals($impersonation['fingerprint'], $this->fingerprint($actor))
            || UserStatus::of($actor) === UserStatus::Blocked
            || ! $actor->can(UserPermission::Impersonate->value)) {
            return null;
        }

        return $actor;
    }

    /**
     * Back to the admin's own account.
     */
    public function stop(User $user, User $actor, Session $session): void
    {
        $this->switchTo($actor, $session);

        $this->events->dispatch(new ImpersonationEnded($user, $actor));
    }

    /**
     * Signs this browser out of both accounts. The user's own devices keep their "remember me", which logout() would end.
     */
    public function signOut(User $user, Session $session): void
    {
        $actor = $this->users->find($session->get(self::SESSION_KEY.'.actor'));

        $this->guard()->logoutCurrentDevice();
        $session->invalidate();
        $session->regenerateToken();

        if ($actor !== null) {
            $this->events->dispatch(new ImpersonationEnded($user, $actor));
        }
    }

    /**
     * No Login event: the user did not sign in, and listeners would record that they did.
     */
    private function switchTo(User $user, Session $session): void
    {
        $guard = $this->guard();

        $session->invalidate();
        $session->regenerateToken();
        $session->put($guard->getName(), $user->getAuthIdentifier());
        $guard->setUser($user);
    }

    /**
     * Changes with the password and with the remember token, which signing out everywhere replaces.
     */
    private function fingerprint(User $user): string
    {
        return hash_hmac(self::FINGERPRINT_HASH, $user->getAuthPassword().'|'.$user->getRememberToken(), (string) $this->config->get('app.key'));
    }

    private function guard(): SessionGuard
    {
        $guard = $this->auth->guard($this->config->get('fortify.guard'));

        return $guard instanceof SessionGuard ? $guard : throw new LogicException('Impersonation needs a session guard.');
    }
}
