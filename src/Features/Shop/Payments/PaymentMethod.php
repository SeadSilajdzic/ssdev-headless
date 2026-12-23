<?php

namespace Ssdev\Headless\Features\Shop\Payments;

use Ssdev\Headless\Features\Shop\Order;

/**
 * A way to pay. An application adds its own, such as a card payment, under headless.shop.payment_methods.
 */
interface PaymentMethod
{
    /**
     * Stored with the order, so it must not change.
     */
    public function key(): string;

    public function label(): string;

    public function isAvailable(): bool;

    /**
     * What the customer reads after ordering, such as where to send the money.
     */
    public function instructions(Order $order): ?string;

    public function isOnline(): bool;

    /**
     * Where the customer goes to pay, or null when nothing is paid online. Asked each time they want to pay.
     * Once the money arrives, the application calls OrderService::markPaid().
     */
    public function paymentUrl(Order $order): ?string;
}
