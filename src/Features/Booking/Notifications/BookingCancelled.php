<?php

namespace Ssdev\Headless\Features\Booking\Notifications;

final class BookingCancelled extends CustomerNotification
{
    protected function texts(): string
    {
        return 'cancelled';
    }
}
