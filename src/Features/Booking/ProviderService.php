<?php

namespace Ssdev\Headless\Features\Booking;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Validation\ValidationException;

final class ProviderService
{
    public function __construct(private ConnectionInterface $database) {}

    /**
     * @param  array<string, mixed>  $fields
     * @param  list<int>  $serviceIds
     * @param  list<array{weekday: int, starts_at: string, ends_at: string}>  $hours
     */
    public function save(Provider $provider, array $fields, array $serviceIds, array $hours): Provider
    {
        return $this->database->transaction(function () use ($provider, $fields, $serviceIds, $hours): Provider {
            $provider->fill($fields)->save();
            $provider->services()->sync($serviceIds);
            $provider->workingHours()->delete();
            $provider->workingHours()->createMany($hours);

            return $provider;
        });
    }

    public function delete(Provider $provider): void
    {
        if ($provider->appointments()->exists()) {
            throw ValidationException::withMessages(['provider' => __('headless::booking.providers.errors.in_use')]);
        }

        $this->database->transaction(function () use ($provider): void {
            // Explicit, so it does not depend on the database enforcing the foreign keys.
            $provider->services()->detach();
            $provider->workingHours()->delete();
            $provider->timeOff()->delete();
            $provider->delete();
        });
    }
}
