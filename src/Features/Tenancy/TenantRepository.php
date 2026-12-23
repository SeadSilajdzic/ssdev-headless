<?php

namespace Ssdev\Headless\Features\Tenancy;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\LazyCollection;
use Ssdev\Headless\Features\Tenancy\Criteria\SortTenants;
use Ssdev\Headless\Features\Tenancy\Criteria\TenantCriteria;
use Ssdev\Headless\Support\PageSize;

final class TenantRepository
{
    public function __construct(private PageSize $pageSize) {}

    /**
     * @param  list<TenantCriteria>  $criteria
     * @return LengthAwarePaginator<int, Tenant>
     */
    public function paginate(array $criteria, ?int $perPage = null): LengthAwarePaginator
    {
        $query = Tenant::query()->with('owner');
        $sorted = false;

        foreach ($criteria as $criterion) {
            $query = $criterion->apply($query);
            $sorted = $sorted || $criterion instanceof SortTenants;
        }

        if (! $sorted) {
            $query = (new SortTenants(null, null))->apply($query);
        }

        return $query->paginate($this->pageSize->limit($perPage ?? $this->pageSize->default()));
    }

    /**
     * @param  list<string>  $subdomains  every tenant when empty
     * @return LazyCollection<int, Tenant>
     */
    public function withOwnDatabase(array $subdomains = []): LazyCollection
    {
        return Tenant::query()
            ->whereNotNull('database')
            ->when($subdomains !== [], fn (Builder $query) => $query->whereIn('subdomain', $subdomains))
            ->lazyById();
    }

    public function findOrFail(int|string $id): Tenant
    {
        return Tenant::query()->findOrFail($id);
    }
}
