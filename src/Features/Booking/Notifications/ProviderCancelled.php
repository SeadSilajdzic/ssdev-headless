<?php

namespace Ssdev\Headless\Features\Booking\Notifications;

final class ProviderCancelled extends ProviderNotification
{
    protected function texts(): string
    {
        return 'provider_cancelled';
    }
}
