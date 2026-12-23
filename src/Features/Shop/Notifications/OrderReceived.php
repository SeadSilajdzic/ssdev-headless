<?php

namespace Ssdev\Headless\Features\Shop\Notifications;

/**
 * For the people who handle orders.
 */
final class OrderReceived extends OrderNotification
{
    protected function texts(): string
    {
        return 'received';
    }

    protected function url(): string
    {
        return route('headless.shop.orders.show', $this->order->id);
    }
}
