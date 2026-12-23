<?php

namespace Ssdev\Headless\Features\Shop\Events;

use Ssdev\Headless\Features\Shop\Order;

final class OrderStatusChanged
{
    public function __construct(public readonly Order $order) {}
}
