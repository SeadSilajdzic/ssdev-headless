<?php

namespace Ssdev\Headless\Permissions;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder;
use Spatie\Permission\PermissionRegistrar;

/**
 * Names of the permissions assigned to a user, directly or through a role, whatever team is current.
 */
final class AssignedPermissions
{
    public function __construct(
        private Repository $config,
        private PermissionRegistrar $registrar,
        private GlobalAssignments $assignments,
    ) {}

    /**
     * @return list<string>
     */
    public function anywhere(Model $user): array
    {
        return $this->names($user, fn (Builder $query) => $query);
    }

    /**
     * Only those given outside any team.
     *
     * @return list<string>
     */
    public function outsideTeams(Model $user): array
    {
        return $this->names($user, fn (Builder $query, string $table) => $this->assignments->onTable($query, $table));
    }

    /**
     * @param  callable(Builder, string): mixed  $limit
     * @return list<string>
     */
    private function names(Model $user, callable $limit): array
    {
        $tables = $this->config->get('permission.table_names');
        $morphKey = $this->config->get('permission.column_names.model_morph_key');
        $pivotRole = $this->registrar->pivotRole;
        $pivotPermission = $this->registrar->pivotPermission;
        $ownedBy = fn (Builder $query, string $table) => $limit($query
            ->where($table.'.'.GlobalAssignments::MODEL_TYPE, $user->getMorphClass())
            ->where($table.'.'.$morphKey, $user->getKey()), $table);

        // The user's own connection, as assignments live next to the account.
        return $user->getConnection()->table($tables['permissions'])
            ->whereIn('id', fn (Builder $direct) => $ownedBy($direct->select($pivotPermission)->from($tables['model_has_permissions']), $tables['model_has_permissions']))
            ->orWhereIn('id', fn (Builder $viaRoles) => $ownedBy(
                $viaRoles->select($tables['role_has_permissions'].'.'.$pivotPermission)
                    ->from($tables['role_has_permissions'])
                    ->join($tables['model_has_roles'], $tables['model_has_roles'].'.'.$pivotRole, '=', $tables['role_has_permissions'].'.'.$pivotRole),
                $tables['model_has_roles'],
            ))
            ->pluck('name')
            ->map(fn (mixed $name): string => (string) $name)
            ->all();
    }
}
