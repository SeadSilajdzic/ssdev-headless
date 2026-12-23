<?php

namespace Ssdev\Headless\Features\Shop\Payments;

use Ssdev\Headless\Features\Shop\Order;

final class CashOnDelivery implements PaymentMethod
{
    public function key(): string
    {
        return 'cash_on_delivery';
    }

    public function label(): string
    {
        return __('headless::shop.payments.cash_on_delivery');
    }

    public function isAvailable(): bool
    {
        return true;
    }

    public function instructions(Order $order): ?string
    {
        return null;
    }

    public function isOnline(): bool
    {
        return false;
    }

    public function paymentUrl(Order $order): ?string
    {
        return null;
    }
}
