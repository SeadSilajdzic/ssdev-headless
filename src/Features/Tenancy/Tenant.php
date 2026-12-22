<?php

namespace Ssdev\Headless\Features\Tenancy;

use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Auth\User;
use Illuminate\Foundation\Bus\PendingDispatch;
use Illuminate\Support\Carbon;
use Spatie\Multitenancy\Models\Tenant as SpatieTenant;

/**
 * @property int $id
 * @property string $name
 * @property string $subdomain
 * @property string|null $database
 * @property int|null $owner_id
 * @property Carbon|null $suspended_at
 * @property Carbon|null $created_at
 * @property-read User|null $owner
 */
final class Tenant extends SpatieTenant
{
    protected $table = 'tenants';

    protected $casts = ['suspended_at' => 'datetime'];

    public function isSuspended(): bool
    {
        return $this->suspended_at !== null;
    }

    public function hasOwnDatabase(): bool
    {
        return $this->database !== null;
    }

    /**
     * The owner wherever the tenant keeps its accounts; the owner relation only reaches the shared database.
     */
    public function ownerAccount(): ?User
    {
        return $this->hasOwnDatabase()
            ? $this->execute(fn (): ?User => $this->ownerModel()->newQuery()->find($this->owner_id))
            : $this->owner;
    }

    /**
     * Read past the tenant scope, since the panel lists owners from the central level.
     *
     * @return HasOne<User, $this>
     */
    public function owner(): HasOne
    {
        $account = $this->ownerModel();

        // One of the tenant's own accounts: owner_id has no foreign key, so it alone could name any account.
        return $this->hasOne($account::class, TenantContext::COLUMN)
            ->withoutGlobalScope(TenantScope::class)
            ->whereIn($account->getQualifiedKeyName(), fn (Builder $owners) => $owners
                ->select('owner_id')
                ->from($this->getTable())
                ->whereColumn($this->getQualifiedKeyName(), $account->qualifyColumn(TenantContext::COLUMN)));
    }

    private function ownerModel(): User
    {
        /** @var class-string<User> $model */
        $model = config('auth.providers.users.model');

        return new $model;
    }

    public function execute(callable $callable): mixed
    {
        return parent::execute(function (self $tenant) use ($callable): mixed {
            $result = $callable($tenant);

            // A pending dispatch is sent when it is destroyed, so it must not outlive this tenant: fn () => Job::dispatch().
            return $result instanceof PendingDispatch ? null : $result;
        });
    }
}
