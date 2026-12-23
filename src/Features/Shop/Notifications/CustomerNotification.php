<?php

namespace Ssdev\Headless\Features\Shop\Notifications;

use Illuminate\Support\Facades\Route;

/**
 * For the customer, with the link to their own order when the public pages are on.
 */
abstract class CustomerNotification extends OrderNotification
{
    public const PAGE = 'headless.shop.public.orders.show';

    protected function url(): ?string
    {
        return Route::has(self::PAGE) ? route(self::PAGE, $this->order->reference) : null;
    }
}
