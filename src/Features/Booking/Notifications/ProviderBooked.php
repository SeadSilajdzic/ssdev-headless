<?php

namespace Ssdev\Headless\Features\Booking\Notifications;

final class ProviderBooked extends ProviderNotification
{
    protected function texts(): string
    {
        return 'provider_booked';
    }
}
