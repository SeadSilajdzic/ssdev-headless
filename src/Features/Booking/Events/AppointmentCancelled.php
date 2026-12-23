<?php

namespace Ssdev\Headless\Features\Booking\Events;

use Ssdev\Headless\Features\Booking\Appointment;

final class AppointmentCancelled
{
    public function __construct(public readonly Appointment $appointment, public readonly bool $byCustomer) {}
}
