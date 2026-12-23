<?php

namespace Ssdev\Headless\Features\Booking;

use Ssdev\Headless\Features\Feature;
use Ssdev\Headless\Features\FeatureModule;

final class BookingModule implements FeatureModule
{
    public const MIGRATION = 'create_booking_tables';

    public function key(): string
    {
        return Feature::Booking->value;
    }

    public function label(): string
    {
        return 'Booking';
    }

    public function composerPackages(): array
    {
        return [];
    }

    public function serviceProvider(): string
    {
        return BookingServiceProvider::class;
    }

    public function installSteps(): array
    {
        return [];
    }

    public function migrations(): array
    {
        return [self::MIGRATION => __DIR__.'/../../../database/migrations/booking/'.self::MIGRATION.'.php'];
    }

    public function userTraits(): array
    {
        return [];
    }

    public function permissions(): array
    {
        return [BookingPermission::class];
    }

    public function apiContractTest(): string
    {
        return 'HeadlessBookingApiContractTest.php';
    }
}
