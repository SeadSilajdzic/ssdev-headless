<?php

namespace Ssdev\Headless\Features\Booking\Notifications;

/**
 * For the person who will take, or was going to take, the appointment.
 */
abstract class ProviderNotification extends AppointmentNotification
{
    protected function url(): string
    {
        return route('headless.booking.appointments.show', $this->appointment->id);
    }
}
