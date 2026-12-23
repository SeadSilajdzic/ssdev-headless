<?php

namespace Ssdev\Headless\Permissions;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Foundation\Auth\User;
use Spatie\Permission\PermissionRegistrar;

/**
 * Finds the users who hold a permission outside any team, directly or through a role.
 */
final class PermissionHolders
{
    public function __construct(
        private Repository $config,
        private PermissionRegistrar $registrar,
        private GlobalAssignments $assignments,
    ) {}

    /**
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public function restrict(Builder $query, string $permission): Builder
    {
        $model = $query->getModel();
        $tables = $this->config->get('permission.table_names');
        $morphKey = $this->config->get('permission.column_names.model_morph_key');
        $permissionIds = fn (QueryBuilder $ids) => $ids->select('id')->from($tables['permissions'])->where('name', $permission);

        return $query->where(fn (Builder $holders) => $holders
            ->whereIn($model->getQualifiedKeyName(), fn (QueryBuilder $direct) => $this->assignments->onTable($direct
                ->select($morphKey)
                ->from($tables['model_has_permissions'])
                ->whereIn($this->registrar->pivotPermission, $permissionIds)
                ->where(GlobalAssignments::MODEL_TYPE, $model->getMorphClass()), $tables['model_has_permissions']))
            ->orWhereIn($model->getQualifiedKeyName(), fn (QueryBuilder $viaRoles) => $this->assignments->onTable($viaRoles
                ->select($tables['model_has_roles'].'.'.$morphKey)
                ->from($tables['model_has_roles'])
                ->join($tables['role_has_permissions'], $tables['role_has_permissions'].'.'.$this->registrar->pivotRole, '=', $tables['model_has_roles'].'.'.$this->registrar->pivotRole)
                ->whereIn($tables['role_has_permissions'].'.'.$this->registrar->pivotPermission, $permissionIds)
                ->where($tables['model_has_roles'].'.'.GlobalAssignments::MODEL_TYPE, $model->getMorphClass()), $tables['model_has_roles'])));
    }
}
