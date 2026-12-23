<?php

namespace Ssdev\Headless\Features\Booking;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Ssdev\Headless\Support\Records\RecordPaginator;
use Ssdev\Headless\Support\Records\SortRecords;

final class TimeOffRepository
{
    public function __construct(
        private RecordPaginator $paginator,
        private BookingClock $clock,
    ) {}

    /**
     * Current and future ones, the nearest first.
     *
     * @return LengthAwarePaginator<int, TimeOff>
     */
    public function upcoming(?int $perPage = null): LengthAwarePaginator
    {
        $query = TimeOff::query()->with('provider')->where('ends_at', '>', $this->clock->stored(now()));

        return $this->paginator->paginate($query, [new SortRecords('starts_at')], $perPage);
    }

    /**
     * @return Collection<int, TimeOff>
     */
    public function between(CarbonImmutable $from, CarbonImmutable $until): Collection
    {
        return TimeOff::query()
            ->where('starts_at', '<', $this->clock->stored($until))
            ->where('ends_at', '>', $this->clock->stored($from))
            ->orderBy('starts_at')
            ->get();
    }

    public function findOrFail(int|string $id): TimeOff
    {
        return TimeOff::query()->with('provider')->findOrFail($id);
    }
}
