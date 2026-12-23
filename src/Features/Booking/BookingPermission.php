<?php

namespace Ssdev\Headless\Features\Booking;

use Ssdev\Headless\Permissions\GlobalPermission;

/**
 * Global, as the calendar belongs to the whole application rather than to a team.
 */
enum BookingPermission: string implements GlobalPermission
{
    case View = 'booking.view';
    case Edit = 'booking.edit';
    case Delete = 'booking.delete';
    case Settings = 'booking.settings';

    public function group(): string
    {
        return 'headless::booking.group';
    }
}
