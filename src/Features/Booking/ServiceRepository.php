<?php

namespace Ssdev\Headless\Features\Booking;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Ssdev\Headless\Support\Records\RecordCriteria;
use Ssdev\Headless\Support\Records\RecordPaginator;

final class ServiceRepository
{
    public function __construct(private RecordPaginator $paginator) {}

    /**
     * @param  list<RecordCriteria>  $criteria
     * @return LengthAwarePaginator<int, Service>
     */
    public function paginate(array $criteria, ?int $perPage = null): LengthAwarePaginator
    {
        return $this->paginator->paginate(Service::query(), $criteria, $perPage);
    }

    /**
     * @return Collection<int, Service>
     */
    public function all(): Collection
    {
        return Service::query()->orderBy('name')->get();
    }

    /**
     * What customers can choose: active services someone active offers.
     *
     * @return Collection<int, Service>
     */
    public function bookable(): Collection
    {
        return Service::query()
            ->with(['providers' => fn ($providers) => $providers->where('is_active', true)->orderBy('name')])
            ->where('is_active', true)
            ->whereHas('providers', fn ($providers) => $providers->where('is_active', true))
            ->orderBy('name')
            ->get();
    }

    public function findOrFail(int|string $id): Service
    {
        return Service::query()->findOrFail($id);
    }

    public function findBookableOrFail(int|string $id): Service
    {
        return Service::query()->where('is_active', true)->findOrFail($id);
    }
}
