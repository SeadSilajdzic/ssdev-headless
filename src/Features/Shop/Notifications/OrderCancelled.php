<?php

namespace Ssdev\Headless\Features\Shop\Notifications;

final class OrderCancelled extends CustomerNotification
{
    protected function texts(): string
    {
        return 'cancelled';
    }
}
