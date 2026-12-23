<?php

namespace Ssdev\Headless\Features\Booking;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Validation\ValidationException;

final class ServiceCatalogService
{
    public function __construct(private ConnectionInterface $database) {}

    /**
     * @param  array<string, mixed>  $fields
     */
    public function create(array $fields): Service
    {
        return Service::query()->create($fields);
    }

    /**
     * Appointments already made keep the length and price they were booked with.
     *
     * @param  array<string, mixed>  $fields
     */
    public function update(Service $service, array $fields): Service
    {
        $service->update($fields);

        return $service;
    }

    public function delete(Service $service): void
    {
        if ($service->appointments()->exists()) {
            throw ValidationException::withMessages(['service' => __('headless::booking.services.errors.in_use')]);
        }

        $this->database->transaction(function () use ($service): void {
            $service->providers()->detach();
            $service->delete();
        });
    }
}
