<?php

namespace Ssdev\Headless\Features\Booking;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Ssdev\Headless\Support\Records\RecordCriteria;
use Ssdev\Headless\Support\Records\RecordPaginator;

final class ProviderRepository
{
    private const RELATIONS = ['user', 'services', 'workingHours'];

    public function __construct(private RecordPaginator $paginator) {}

    /**
     * @param  list<RecordCriteria>  $criteria
     * @return LengthAwarePaginator<int, Provider>
     */
    public function paginate(array $criteria, ?int $perPage = null): LengthAwarePaginator
    {
        return $this->paginator->paginate(Provider::query()->with(self::RELATIONS), $criteria, $perPage);
    }

    /**
     * @return Collection<int, Provider>
     */
    public function all(): Collection
    {
        return Provider::query()->with(self::RELATIONS)->orderBy('name')->get();
    }

    public function findOrFail(int|string $id): Provider
    {
        return Provider::query()->with(self::RELATIONS)->findOrFail($id);
    }

    /**
     * @return Collection<int, Provider> active ones who offer the service, or only the one asked for
     */
    public function offering(Service $service, ?int $providerId = null): Collection
    {
        return Provider::query()
            ->with('workingHours')
            ->where('is_active', true)
            ->whereHas('services', fn ($services) => $services->whereKey($service->id))
            ->when($providerId !== null, fn ($query) => $query->whereKey($providerId))
            ->orderBy('name')
            ->get();
    }

    /**
     * Makes everyone else who wants this provider wait until the transaction ends.
     */
    public function lock(int $id): Provider
    {
        return Provider::query()->lockForUpdate()->findOrFail($id);
    }
}
