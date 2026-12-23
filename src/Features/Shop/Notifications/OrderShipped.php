<?php

namespace Ssdev\Headless\Features\Shop\Notifications;

final class OrderShipped extends CustomerNotification
{
    protected function texts(): string
    {
        return 'shipped';
    }
}
