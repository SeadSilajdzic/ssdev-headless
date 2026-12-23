<?php

namespace Ssdev\Headless\Features\Booking;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Ssdev\Headless\Features\Booking\Events\AppointmentBooked;
use Ssdev\Headless\Features\Booking\Events\AppointmentCancelled;
use Ssdev\Headless\Features\Booking\Events\AppointmentRescheduled;

final class AppointmentService
{
    public const REFERENCE_LENGTH = 40;

    public function __construct(
        private AppointmentRepository $appointments,
        private ProviderRepository $providers,
        private Availability $availability,
        private BookingClock $clock,
        private BookingRules $rules,
        private ConnectionInterface $database,
        private Dispatcher $events,
    ) {}

    /**
     * A customer's own booking, held to working hours, time off and the notice limits.
     */
    public function bookAsCustomer(Service $service, ?int $providerId, CarbonImmutable $startsAt, CustomerDetails $customer): Appointment
    {
        // Someone may take the chosen provider in the meantime; with several free ones the next is tried.
        foreach ($this->availability->providersFreeAt($service, $providerId, $startsAt) as $provider) {
            $appointment = $this->tryToBook($service, $provider->id, $startsAt, $customer);

            if ($appointment !== null) {
                $this->events->dispatch(new AppointmentBooked($appointment, byCustomer: true));

                return $appointment;
            }
        }

        throw $this->taken('headless::booking.errors.unavailable');
    }

    /**
     * Staff may book outside working hours, but never over another appointment.
     */
    public function book(Service $service, int $providerId, CarbonImmutable $startsAt, CustomerDetails $customer): Appointment
    {
        $appointment = $this->tryToBook($service, $providerId, $startsAt, $customer) ?? throw $this->taken('headless::booking.errors.overlap');
        $this->events->dispatch(new AppointmentBooked($appointment, byCustomer: false));

        return $appointment;
    }

    /**
     * A new service brings its own length and price; keeping the service keeps what was booked.
     */
    public function update(Appointment $appointment, Service $service, int $providerId, CarbonImmutable $startsAt, CustomerDetails $customer): Appointment
    {
        $isRescheduled = ! $appointment->starts_at->equalTo($startsAt) || $appointment->provider_id !== $providerId;

        $this->database->transaction(function () use ($appointment, $service, $providerId, $startsAt, $customer): void {
            $this->providers->lock($providerId);

            if ($appointment->service_id !== $service->id) {
                $this->place($appointment, $service, $startsAt);
            } else {
                $this->move($appointment, $startsAt);
            }

            $appointment->provider_id = $providerId;

            if (! $appointment->isCancelled()) {
                $this->ensureFree($appointment);
            }

            $appointment->fill($customer->toColumns())->save();
        });

        $appointment->load(['service', 'provider']);

        if ($isRescheduled && $appointment->status === AppointmentStatus::Booked) {
            $this->events->dispatch(new AppointmentRescheduled($appointment));
        }

        return $appointment;
    }

    public function changeStatus(Appointment $appointment, AppointmentStatus $status): Appointment
    {
        if ($appointment->status === $status) {
            return $appointment;
        }

        if ($status === AppointmentStatus::Cancelled) {
            return $this->cancel($appointment, byCustomer: false);
        }

        $this->database->transaction(function () use ($appointment, $status): void {
            $this->providers->lock($appointment->provider_id);
            // A cancelled appointment gave up its time, which may be someone else's by now.
            $this->ensureFree($appointment);
            $appointment->forceFill(['status' => $status, 'cancelled_at' => null])->save();
        });

        return $appointment;
    }

    public function cancelAsCustomer(Appointment $appointment): Appointment
    {
        if (! $this->rules->customerMayCancel($appointment)) {
            throw ValidationException::withMessages(['appointment' => __('headless::booking.errors.too_late_to_cancel')]);
        }

        return $this->cancel($appointment, byCustomer: true);
    }

    public function delete(Appointment $appointment): void
    {
        $appointment->delete();
    }

    private function cancel(Appointment $appointment, bool $byCustomer): Appointment
    {
        $appointment->forceFill(['status' => AppointmentStatus::Cancelled, 'cancelled_at' => now()])->save();
        $this->events->dispatch(new AppointmentCancelled($appointment, $byCustomer));

        return $appointment;
    }

    private function tryToBook(Service $service, int $providerId, CarbonImmutable $startsAt, CustomerDetails $customer): ?Appointment
    {
        $appointment = new Appointment($customer->toColumns());
        $appointment->provider_id = $providerId;
        $appointment->reference = Str::random(self::REFERENCE_LENGTH);
        $appointment->status = AppointmentStatus::Booked;
        $this->place($appointment, $service, $startsAt);

        $isBooked = $this->database->transaction(function () use ($appointment): bool {
            $this->providers->lock($appointment->provider_id);

            return $this->isFree($appointment) && $appointment->save();
        });

        return $isBooked ? $appointment->load(['service', 'provider']) : null;
    }

    private function place(Appointment $appointment, Service $service, CarbonImmutable $startsAt): void
    {
        $appointment->service_id = $service->id;
        $appointment->price = $service->price;
        $appointment->starts_at = $this->clock->stored($startsAt);
        $appointment->ends_at = $appointment->starts_at->addMinutes($service->duration_minutes);
        $appointment->busy_until = $appointment->ends_at->addMinutes($service->buffer_minutes);
    }

    private function move(Appointment $appointment, CarbonImmutable $startsAt): void
    {
        $seconds = (int) $appointment->starts_at->diffInSeconds($startsAt);
        $appointment->starts_at = $this->clock->stored($startsAt);
        $appointment->ends_at = $appointment->ends_at->addSeconds($seconds);
        $appointment->busy_until = $appointment->busy_until->addSeconds($seconds);
    }

    private function ensureFree(Appointment $appointment): void
    {
        if (! $this->isFree($appointment)) {
            throw $this->taken('headless::booking.errors.overlap');
        }
    }

    private function isFree(Appointment $appointment): bool
    {
        return ! $this->appointments->isOccupied($appointment->provider_id, $appointment->starts_at, $appointment->busy_until, $appointment);
    }

    private function taken(string $message): ValidationException
    {
        return ValidationException::withMessages(['starts_at' => __($message)]);
    }
}
