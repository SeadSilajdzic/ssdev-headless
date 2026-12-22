<?php

namespace Ssdev\Headless\Features\Tenancy;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Auth\User;
use Illuminate\Validation\ValidationException;
use Ssdev\Headless\Features\Tenancy\Events\TenantCreated;
use Ssdev\Headless\Features\Tenancy\Events\TenantResumed;
use Ssdev\Headless\Features\Tenancy\Events\TenantSuspended;
use Throwable;

final class TenantService
{
    public function __construct(
        private ConnectionInterface $database,
        private TenantOwnerService $owners,
        private TenantDatabases $databases,
        private Dispatcher $events,
    ) {}

    public function create(User $actor, string $name, string $subdomain, string $ownerEmail): Tenant
    {
        try {
            $tenant = $this->databases->enabled()
                ? $this->createWithDatabase($name, $subdomain, $ownerEmail)
                : $this->database->transaction(function () use ($name, $subdomain, $ownerEmail): Tenant {
                    $tenant = $this->store($name, $subdomain);
                    $this->owners->createOwner($tenant, $ownerEmail);

                    return $tenant;
                });
        } catch (UniqueConstraintViolationException) {
            // A parallel request took the subdomain after this one's validation passed.
            throw ValidationException::withMessages(['subdomain' => __('headless::tenancy.errors.subdomain_taken')]);
        }

        $this->owners->invite($tenant);
        $this->events->dispatch(new TenantCreated($tenant, $actor));

        return $tenant;
    }

    /**
     * No transaction spans two databases, so a failed step removes what the earlier ones made.
     */
    private function createWithDatabase(string $name, string $subdomain, string $ownerEmail): Tenant
    {
        $tenant = $this->store($name, $subdomain);

        try {
            $this->databases->create($tenant);
            $this->owners->createOwner($tenant, $ownerEmail);
        } catch (Throwable $exception) {
            if ($tenant->hasOwnDatabase()) {
                $this->databases->drop($tenant->database);
            }

            $tenant->delete();

            throw $exception;
        }

        return $tenant;
    }

    private function store(string $name, string $subdomain): Tenant
    {
        return Tenant::query()->forceCreate(['name' => $name, 'subdomain' => mb_strtolower(trim($subdomain))]);
    }

    public function rename(Tenant $tenant, string $name): void
    {
        $tenant->forceFill(['name' => $name])->save();
    }

    public function suspend(User $actor, Tenant $tenant): void
    {
        // Conditional, so a repeated or parallel call keeps the first time and records one suspension.
        $suspended = Tenant::query()->whereKey($tenant->getKey())->whereNull('suspended_at')->update(['suspended_at' => now()]);
        $tenant->refresh();

        if ($suspended > 0) {
            $this->events->dispatch(new TenantSuspended($tenant, $actor));
        }
    }

    public function resume(User $actor, Tenant $tenant): void
    {
        $resumed = Tenant::query()->whereKey($tenant->getKey())->whereNotNull('suspended_at')->update(['suspended_at' => null]);
        $tenant->refresh();

        if ($resumed > 0) {
            $this->events->dispatch(new TenantResumed($tenant, $actor));
        }
    }
}
