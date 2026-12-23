<?php

namespace Ssdev\Headless\Features\Booking;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Config\Repository;

/**
 * Limits on what customers may book and cancel themselves, from config/headless.php.
 */
final class BookingRules
{
    public function __construct(
        private Repository $config,
        private BookingClock $clock,
    ) {}

    public function slotMinutes(): int
    {
        return max(5, (int) $this->config->get('headless.booking.slot_minutes'));
    }

    public function earliestStart(): CarbonImmutable
    {
        return $this->clock->local(now())->addMinutes((int) $this->config->get('headless.booking.min_notice_minutes'));
    }

    public function lastDay(): CarbonImmutable
    {
        return $this->clock->today()->addDays((int) $this->config->get('headless.booking.max_days_ahead'));
    }

    public function customerMayCancel(Appointment $appointment): bool
    {
        return $appointment->status === AppointmentStatus::Booked
            && $appointment->starts_at->subMinutes((int) $this->config->get('headless.booking.cancel_notice_minutes'))->isFuture();
    }
}
