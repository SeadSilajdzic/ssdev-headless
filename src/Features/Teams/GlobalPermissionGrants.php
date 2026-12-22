<?php

namespace Ssdev\Headless\Features\Teams;

use Illuminate\Database\Eloquent\Model;
use Ssdev\Headless\Permissions\AssignedPermissions;

/**
 * Names of the permissions a user holds outside any team, directly or through a role. Read once per request,
 * so checking every permission for a page costs one query.
 */
final class GlobalPermissionGrants
{
    /** @var array<string, list<string>> */
    private array $granted = [];

    public function __construct(private AssignedPermissions $permissions) {}

    /**
     * @return list<string>
     */
    public function of(Model $user): array
    {
        // Ids repeat across databases, so the connection is part of the key.
        $key = implode('|', [$user->getConnection()->getName(), $user->getMorphClass(), $user->getKey()]);

        return $this->granted[$key] ??= $this->permissions->outsideTeams($user);
    }
}
