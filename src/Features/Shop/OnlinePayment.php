<?php

namespace Ssdev\Headless\Features\Shop;

use Ssdev\Headless\Features\Shop\Payments\PaymentMethods;

/**
 * Sends a customer to pay an order that still waits for its money.
 */
final class OnlinePayment
{
    public function __construct(private PaymentMethods $methods) {}

    public function isPossible(Order $order): bool
    {
        return $order->isAwaitingPayment() && $this->methods->of($order)?->isOnline() === true;
    }

    public function urlFor(Order $order): ?string
    {
        return $this->isPossible($order) ? $this->methods->of($order)?->paymentUrl($order) : null;
    }

    /**
     * Right after ordering: the order stands even when the payment service does not answer, and can be paid later.
     */
    public function urlAfterCheckout(Order $order): ?string
    {
        return rescue(fn () => $this->urlFor($order));
    }
}
