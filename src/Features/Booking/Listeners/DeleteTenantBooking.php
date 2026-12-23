<?php

namespace Ssdev\Headless\Features\Booking\Listeners;

use Ssdev\Headless\Features\Booking\Appointment;
use Ssdev\Headless\Features\Booking\Provider;
use Ssdev\Headless\Features\Booking\Service;
use Ssdev\Headless\Features\Booking\TimeOff;
use Ssdev\Headless\Features\Booking\WorkingHours;
use Ssdev\Headless\Features\Tenancy\Events\TenantDeleting;

/**
 * Runs inside the tenant being deleted, so the tenant scope finds only its records.
 */
final class DeleteTenantBooking
{
    public function handle(TenantDeleting $event): void
    {
        // Appointments first: services and providers refuse to go while one points at them.
        Appointment::query()->delete();
        Provider::query()->each(fn (Provider $provider) => $provider->services()->detach());

        foreach ([TimeOff::class, WorkingHours::class, Provider::class, Service::class] as $model) {
            $model::query()->delete();
        }
    }
}
