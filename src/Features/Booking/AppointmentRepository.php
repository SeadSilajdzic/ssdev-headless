<?php

namespace Ssdev\Headless\Features\Booking;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Ssdev\Headless\Support\Records\RecordCriteria;
use Ssdev\Headless\Support\Records\RecordPaginator;

final class AppointmentRepository
{
    private const RELATIONS = ['service', 'provider'];

    public function __construct(
        private RecordPaginator $paginator,
        private BookingClock $clock,
    ) {}

    /**
     * @param  list<RecordCriteria>  $criteria
     * @return LengthAwarePaginator<int, Appointment>
     */
    public function paginate(array $criteria, ?int $perPage = null): LengthAwarePaginator
    {
        return $this->paginator->paginate(Appointment::query()->with(self::RELATIONS), $criteria, $perPage);
    }

    public function findOrFail(int|string $id): Appointment
    {
        return Appointment::query()->with(self::RELATIONS)->findOrFail($id);
    }

    public function findByReferenceOrFail(string $reference): Appointment
    {
        return Appointment::query()->with(self::RELATIONS)->where('reference', $reference)->firstOrFail();
    }

    /**
     * @return Collection<int, Appointment> everything that starts on the day, cancelled ones too
     */
    public function startingOn(CarbonImmutable $date): Collection
    {
        return Appointment::query()->with(self::RELATIONS)
            ->where('starts_at', '>=', $this->clock->stored($date))
            ->where('starts_at', '<', $this->clock->stored($date->addDay()))
            ->orderBy('starts_at')
            ->get();
    }

    /**
     * @param  list<int>  $providerIds
     * @return Collection<int, Appointment>
     */
    public function occupying(array $providerIds, CarbonImmutable $from, CarbonImmutable $until): Collection
    {
        return $this->overlapping($from, $until)->whereIn('provider_id', $providerIds)->get();
    }

    public function isOccupied(int $providerId, CarbonImmutable $from, CarbonImmutable $until, ?Appointment $except = null): bool
    {
        return $this->overlapping($from, $until)
            ->where('provider_id', $providerId)
            ->when($except?->exists, fn (Builder $query) => $query->whereKeyNot($except?->id))
            ->exists();
    }

    /**
     * @return Builder<Appointment>
     */
    private function overlapping(CarbonImmutable $from, CarbonImmutable $until): Builder
    {
        return Appointment::query()
            ->where('status', '!=', AppointmentStatus::Cancelled)
            ->where('starts_at', '<', $this->clock->stored($until))
            ->where('busy_until', '>', $this->clock->stored($from));
    }
}
