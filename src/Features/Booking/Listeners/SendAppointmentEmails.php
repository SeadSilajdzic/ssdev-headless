<?php

namespace Ssdev\Headless\Features\Booking\Listeners;

use Illuminate\Support\Facades\Notification;
use Ssdev\Headless\Features\Booking\Appointment;
use Ssdev\Headless\Features\Booking\Events\AppointmentBooked;
use Ssdev\Headless\Features\Booking\Events\AppointmentCancelled;
use Ssdev\Headless\Features\Booking\Events\AppointmentRescheduled;
use Ssdev\Headless\Features\Booking\Notifications\AppointmentNotification;
use Ssdev\Headless\Features\Booking\Notifications\BookingCancelled;
use Ssdev\Headless\Features\Booking\Notifications\BookingConfirmed;
use Ssdev\Headless\Features\Booking\Notifications\BookingRescheduled;
use Ssdev\Headless\Features\Booking\Notifications\ProviderBooked;
use Ssdev\Headless\Features\Booking\Notifications\ProviderCancelled;

/**
 * Providers hear only about what customers did; staff changes are made by their own colleagues.
 */
final class SendAppointmentEmails
{
    public function booked(AppointmentBooked $event): void
    {
        $this->toCustomer($event->appointment, new BookingConfirmed($event->appointment));

        if ($event->byCustomer) {
            $this->toProvider($event->appointment, new ProviderBooked($event->appointment));
        }
    }

    public function rescheduled(AppointmentRescheduled $event): void
    {
        $this->toCustomer($event->appointment, new BookingRescheduled($event->appointment));
    }

    public function cancelled(AppointmentCancelled $event): void
    {
        $this->toCustomer($event->appointment, new BookingCancelled($event->appointment));

        if ($event->byCustomer) {
            $this->toProvider($event->appointment, new ProviderCancelled($event->appointment));
        }
    }

    private function toCustomer(Appointment $appointment, AppointmentNotification $notification): void
    {
        // Whoever only corrects the records of a past appointment should not write to the customer.
        if ($appointment->customer_email === null || $appointment->starts_at->isPast()) {
            return;
        }

        // The appointment stands even when the mail server does not answer.
        rescue(fn () => Notification::route('mail', $appointment->customer_email)->notify($notification));
    }

    private function toProvider(Appointment $appointment, AppointmentNotification $notification): void
    {
        $user = $appointment->provider->user;

        if ($user !== null) {
            rescue(fn () => Notification::route('mail', $user->getEmailForVerification())->notify($notification));
        }
    }
}
