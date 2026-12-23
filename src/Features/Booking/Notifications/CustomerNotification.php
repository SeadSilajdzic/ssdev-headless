<?php

namespace Ssdev\Headless\Features\Booking\Notifications;

use Illuminate\Support\Facades\Route;

/**
 * For the customer, with the link to their own appointment when the public pages are on.
 */
abstract class CustomerNotification extends AppointmentNotification
{
    public const PAGE = 'headless.booking.public.show';

    protected function url(): ?string
    {
        return Route::has(self::PAGE) ? route(self::PAGE, $this->appointment->reference) : null;
    }
}
