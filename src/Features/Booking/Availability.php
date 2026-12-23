<?php

namespace Ssdev\Headless\Features\Booking;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

/**
 * Works out when customers can book: working hours, minus time off and what is booked, within the notice limits.
 */
final class Availability
{
    public function __construct(
        private AppointmentRepository $appointments,
        private ProviderRepository $providers,
        private TimeOffRepository $timeOff,
        private BookingClock $clock,
        private BookingRules $rules,
    ) {}

    /**
     * @return list<array{date: string, slots: list<string>}> every day asked for, also those without a free time
     */
    public function days(Service $service, ?int $providerId, CarbonImmutable $from, int $days): array
    {
        $providers = $this->providers->offering($service, $providerId);
        $busy = $this->busy($providers, $from, $from->addDays($days));
        $result = [];

        for ($offset = 0; $offset < $days; $offset++) {
            $date = $from->addDays($offset);
            $slots = [];

            foreach ($providers as $provider) {
                foreach ($this->slotsOn($date, $service, $provider, $busy[$provider->id]) as $slot) {
                    $slots[$slot->getTimestamp()] = $slot->toIso8601String();
                }
            }

            ksort($slots);
            $result[] = ['date' => $date->toDateString(), 'slots' => array_values($slots)];
        }

        return $result;
    }

    /**
     * @return Collection<int, Provider> who can take the appointment, the least busy that day first
     */
    public function providersFreeAt(Service $service, ?int $providerId, CarbonImmutable $startsAt): Collection
    {
        $date = $this->clock->local($startsAt)->startOfDay();
        $providers = $this->providers->offering($service, $providerId);
        $busy = $this->busy($providers, $date, $date->addDay());

        return $providers
            ->filter(fn (Provider $provider) => collect($this->slotsOn($date, $service, $provider, $busy[$provider->id]))->contains(fn (CarbonImmutable $slot) => $slot->equalTo($startsAt)))
            ->sortBy(fn (Provider $provider) => count(array_filter($busy[$provider->id], fn (array $taken) => $this->clock->local($taken[0])->isSameDay($date))))
            ->values();
    }

    /**
     * @param  list<array{CarbonImmutable, CarbonImmutable}>  $busy
     * @return list<CarbonImmutable>
     */
    private function slotsOn(CarbonImmutable $date, Service $service, Provider $provider, array $busy): array
    {
        if ($date->greaterThan($this->rules->lastDay())) {
            return [];
        }

        $earliest = $this->rules->earliestStart();
        $slots = [];

        foreach ($provider->workingHours->where('weekday', $date->dayOfWeekIso) as $hours) {
            $closes = $date->setTimeFromTimeString($hours->ends_at);
            $start = $date->setTimeFromTimeString($hours->starts_at);

            for (; $start->addMinutes($service->duration_minutes)->lessThanOrEqualTo($closes); $start = $start->addMinutes($this->rules->slotMinutes())) {
                $occupiedUntil = $start->addMinutes($service->duration_minutes + $service->buffer_minutes);

                if ($start->greaterThanOrEqualTo($earliest) && ! $this->overlaps($busy, $start, $occupiedUntil)) {
                    $slots[] = $start;
                }
            }
        }

        return $slots;
    }

    /**
     * @param  list<array{CarbonImmutable, CarbonImmutable}>  $busy
     */
    private function overlaps(array $busy, CarbonImmutable $start, CarbonImmutable $end): bool
    {
        foreach ($busy as [$busyFrom, $busyUntil]) {
            if ($busyFrom->lessThan($end) && $busyUntil->greaterThan($start)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  Collection<int, Provider>  $providers
     * @return array<int, list<array{CarbonImmutable, CarbonImmutable}>> keyed by provider
     */
    private function busy(Collection $providers, CarbonImmutable $from, CarbonImmutable $until): array
    {
        $busy = array_fill_keys($providers->modelKeys(), []);
        // The last appointment and its buffer may run past midnight.
        $until = $until->addDay();

        foreach ($this->appointments->occupying($providers->modelKeys(), $from, $until) as $appointment) {
            $busy[$appointment->provider_id][] = [$appointment->starts_at, $appointment->busy_until];
        }

        foreach ($this->timeOff->between($from, $until) as $timeOff) {
            foreach (array_keys($busy) as $providerId) {
                if ($timeOff->provider_id === null || $timeOff->provider_id === $providerId) {
                    $busy[$providerId][] = [$timeOff->starts_at, $timeOff->ends_at];
                }
            }
        }

        return $busy;
    }
}
