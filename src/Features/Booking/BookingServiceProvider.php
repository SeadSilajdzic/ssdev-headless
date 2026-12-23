<?php

namespace Ssdev\Headless\Features\Booking;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\ServiceProvider;
use Ssdev\Headless\Features\Booking\Events\AppointmentBooked;
use Ssdev\Headless\Features\Booking\Events\AppointmentCancelled;
use Ssdev\Headless\Features\Booking\Events\AppointmentRescheduled;
use Ssdev\Headless\Features\Booking\Listeners\DeleteTenantBooking;
use Ssdev\Headless\Features\Booking\Listeners\SendAppointmentEmails;
use Ssdev\Headless\Features\Feature;
use Ssdev\Headless\Features\FeatureRegistry;
use Ssdev\Headless\Features\Tenancy\Events\TenantDeleting;
use Ssdev\Headless\Features\Tenancy\TenantModels;
use Ssdev\Headless\Navigation\NavigationGroup;
use Ssdev\Headless\Navigation\NavigationItem;
use Ssdev\Headless\Navigation\NavigationRegistry;
use Ssdev\Headless\Routing\PackageRoutes;
use Ssdev\Headless\Support\PublicFormLimit;

final class BookingServiceProvider extends ServiceProvider
{
    public const RATE_LIMIT = 'headless.bookings';

    private const TENANT_MODELS = [Service::class, Provider::class, WorkingHours::class, TimeOff::class, Appointment::class];

    public function boot(Dispatcher $events, FeatureRegistry $features, NavigationRegistry $navigation, PublicFormLimit $formLimit): void
    {
        if ($features->isEnabled(Feature::Tenancy->value)) {
            foreach (self::TENANT_MODELS as $model) {
                TenantModels::scope($model);
            }

            $events->listen(TenantDeleting::class, DeleteTenantBooking::class);
        }

        $events->listen(AppointmentBooked::class, [SendAppointmentEmails::class, 'booked']);
        $events->listen(AppointmentRescheduled::class, [SendAppointmentEmails::class, 'rescheduled']);
        $events->listen(AppointmentCancelled::class, [SendAppointmentEmails::class, 'cancelled']);

        $formLimit->register(self::RATE_LIMIT, 'bookings', 'email');

        PackageRoutes::web(__DIR__.'/../../../routes/booking.php');
        PackageRoutes::api(__DIR__.'/../../../routes/booking-api.php');

        if (config('headless.booking.public')) {
            PackageRoutes::web(__DIR__.'/../../../routes/booking-public.php');
            PackageRoutes::api(__DIR__.'/../../../routes/booking-public-api.php');
        }

        $this->addNavigation($navigation);
    }

    private function addNavigation(NavigationRegistry $navigation): void
    {
        $items = [
            'schedule' => ['headless.booking.schedule', 'calendar', BookingPermission::View],
            'appointments' => ['headless.booking.appointments.index', 'calendar-check', BookingPermission::View],
            'services' => ['headless.booking.services.index', 'list', BookingPermission::Settings],
            'providers' => ['headless.booking.providers.index', 'user-round', BookingPermission::Settings],
            'time-off' => ['headless.booking.time-off.index', 'calendar-off', BookingPermission::Settings],
        ];

        foreach ($items as $key => [$route, $icon, $permission]) {
            $navigation->add(new NavigationItem("booking-{$key}", "headless::booking.navigation.{$key}", $route, $icon, NavigationGroup::Booking, permission: $permission->value, section: "headless.booking.{$key}"));
        }
    }
}
