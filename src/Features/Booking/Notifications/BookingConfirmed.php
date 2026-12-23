<?php

namespace Ssdev\Headless\Features\Booking\Notifications;

final class BookingConfirmed extends CustomerNotification
{
    protected function texts(): string
    {
        return 'confirmed';
    }
}
