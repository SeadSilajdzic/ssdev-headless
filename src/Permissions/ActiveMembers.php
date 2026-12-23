<?php

namespace Ssdev\Headless\Permissions;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Auth\User;
use Ssdev\Headless\Features\Feature;
use Ssdev\Headless\Features\FeatureRegistry;

/**
 * People something can be given to: active accounts with a permission, so customers who signed up are never listed.
 */
final class ActiveMembers
{
    public function __construct(
        private Repository $config,
        private FeatureRegistry $features,
        private PermissionHolders $holders,
    ) {}

    /**
     * The actor is always among them, as the application may grant permissions in ways the database does not show.
     *
     * @return Collection<int, User>
     */
    public function with(HeadlessPermission $permission, User $actor): Collection
    {
        return $this->holding($permission)->push($actor)->unique(fn (User $user) => $user->getKey())->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values();
    }

    /**
     * @return Collection<int, User>
     */
    public function holding(HeadlessPermission $permission): Collection
    {
        /** @var class-string<User> $model */
        $model = $this->config->get('auth.providers.users.model');
        $query = $this->holders->restrict($model::query(), (string) $permission->value);

        if ($this->features->isEnabled(Feature::Users->value)) {
            $query->whereNull('blocked_at');
        }

        return $query->get();
    }

    /**
     * @return list<array{id: int|string, name: string}>
     */
    public function options(HeadlessPermission $permission, User $actor): array
    {
        return array_values($this->with($permission, $actor)->map(fn (User $user): array => ['id' => $user->getKey(), 'name' => (string) $user->getAttribute('name')])->all());
    }
}
