<?php

namespace Ssdev\Headless\Features\Booking;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Config\Repository;

/**
 * Working hours and dates people type are in the booking timezone, while the database keeps the application's.
 */
final class BookingClock
{
    public function __construct(private Repository $config) {}

    public function timezone(): string
    {
        return (string) ($this->config->get('headless.booking.timezone') ?? $this->storageTimezone());
    }

    public function today(): CarbonImmutable
    {
        return CarbonImmutable::now($this->timezone())->startOfDay();
    }

    /**
     * @param  string  $time  a date and time without an offset is taken as local, one with an offset as it says
     */
    public function parse(string $time): CarbonImmutable
    {
        return CarbonImmutable::parse($time, $this->timezone())->setTimezone($this->timezone());
    }

    public function local(CarbonInterface $time): CarbonImmutable
    {
        return CarbonImmutable::instance($time)->setTimezone($this->timezone());
    }

    /**
     * Eloquent writes the wall clock of whatever it gets, so a time must be converted before it is saved or compared.
     */
    public function stored(CarbonInterface $time): CarbonImmutable
    {
        return CarbonImmutable::instance($time)->setTimezone($this->storageTimezone());
    }

    private function storageTimezone(): string
    {
        return (string) $this->config->get('app.timezone');
    }
}
