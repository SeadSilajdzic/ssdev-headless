<?php

namespace Ssdev\Headless\Features\Users;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\User;
use Ssdev\Headless\Features\Users\Criteria\SortUsers;
use Ssdev\Headless\Features\Users\Criteria\UserCriteria;
use Ssdev\Headless\Permissions\PermissionHolders;
use Ssdev\Headless\Support\PageSize;

final class ManagedUserRepository
{
    public function __construct(
        private Repository $config,
        private PermissionHolders $holders,
        private PageSize $pageSize,
    ) {}

    /**
     * @param  list<UserCriteria>  $criteria
     * @return LengthAwarePaginator<int, User>
     */
    public function paginate(array $criteria, ?int $perPage = null): LengthAwarePaginator
    {
        $query = $this->query();
        $sorted = false;

        foreach ($criteria as $criterion) {
            $query = $criterion->apply($query);
            $sorted = $sorted || $criterion instanceof SortUsers;
        }

        if (! $sorted) {
            $query = (new SortUsers(null, null))->apply($query);
        }

        return $query->paginate($this->pageSize->limit($perPage ?? $this->pageSize->default()));
    }

    public function findOrFail(int|string $id): User
    {
        return $this->query()->findOrFail($id);
    }

    /**
     * Keys of users who are not blocked and hold the permission, directly or through a role. Call inside a transaction:
     * the rows stay locked until it ends.
     *
     * @return list<int|string>
     */
    public function lockActiveHoldersOf(string $permission): array
    {
        return $this->holders->restrict($this->query(), $permission)
            ->whereNull('blocked_at')
            ->lockForUpdate()
            ->pluck($this->query()->getModel()->getQualifiedKeyName())
            ->all();
    }

    /**
     * @return Builder<User>
     */
    private function query(): Builder
    {
        /** @var class-string<User> $model */
        $model = $this->config->get('auth.providers.users.model');

        return $model::query();
    }
}
