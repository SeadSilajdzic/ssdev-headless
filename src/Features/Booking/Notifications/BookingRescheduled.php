<?php

namespace Ssdev\Headless\Features\Booking\Notifications;

final class BookingRescheduled extends CustomerNotification
{
    protected function texts(): string
    {
        return 'rescheduled';
    }
}
