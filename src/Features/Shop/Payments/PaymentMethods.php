<?php

namespace Ssdev\Headless\Features\Shop\Payments;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Container\Container;
use Ssdev\Headless\Features\Shop\Order;

final class PaymentMethods
{
    public function __construct(
        private Repository $config,
        private Container $container,
    ) {}

    /**
     * @return list<PaymentMethod>
     */
    public function available(): array
    {
        return array_values(array_filter($this->all(), fn (PaymentMethod $method) => $method->isAvailable()));
    }

    public function findAvailable(string $key): ?PaymentMethod
    {
        return $this->first($this->available(), $key);
    }

    /**
     * Null for an old order whose method the application has since removed.
     */
    public function of(Order $order): ?PaymentMethod
    {
        return $this->first($this->all(), $order->payment_method);
    }

    public function labelOf(Order $order): string
    {
        return $this->of($order)?->label() ?? $order->payment_method;
    }

    /**
     * @return list<PaymentMethod>
     */
    private function all(): array
    {
        return array_values(array_map(fn (string $class): PaymentMethod => $this->container->make($class), (array) $this->config->get('headless.shop.payment_methods', [])));
    }

    /**
     * @param  list<PaymentMethod>  $methods
     */
    private function first(array $methods, string $key): ?PaymentMethod
    {
        foreach ($methods as $method) {
            if ($method->key() === $key) {
                return $method;
            }
        }

        return null;
    }
}
