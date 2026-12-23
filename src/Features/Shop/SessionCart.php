<?php

namespace Ssdev\Headless\Features\Shop;

use Illuminate\Contracts\Session\Session;
use Illuminate\Validation\ValidationException;

/**
 * A visitor's cart on the shop pages; API clients keep their own.
 */
final class SessionCart
{
    public const MAX_QUANTITY = 99;

    public const MAX_LINES = 50;

    private const KEY = 'headless.shop.cart';

    public function __construct(
        private Session $session,
        private CartBuilder $builder,
    ) {}

    public function cart(): Cart
    {
        return $this->builder->build($this->quantities());
    }

    public function count(): int
    {
        return array_sum($this->quantities());
    }

    public function add(int $variantId, int $quantity): void
    {
        $this->set($variantId, ($this->quantities()[$variantId] ?? 0) + $quantity);
    }

    public function set(int $variantId, int $quantity): void
    {
        $quantities = $this->quantities();
        unset($quantities[$variantId]);

        if ($quantity > 0) {
            if (count($quantities) >= self::MAX_LINES) {
                throw ValidationException::withMessages(['variant_id' => __('headless::shop.errors.cart_full')]);
            }

            $quantities[$variantId] = min($quantity, self::MAX_QUANTITY);
        }

        ksort($quantities);
        $this->session->put(self::KEY, $quantities);
    }

    /**
     * Forgets what is no longer for sale, once the visitor was told.
     */
    public function keepOnly(Cart $cart): void
    {
        $quantities = [];

        foreach ($cart->lines as $line) {
            $quantities[$line->variant->id] = $line->quantity;
        }

        $this->session->put(self::KEY, $quantities);
    }

    public function clear(): void
    {
        $this->session->forget(self::KEY);
    }

    /**
     * @return array<int, int>
     */
    private function quantities(): array
    {
        return $this->session->get(self::KEY, []);
    }
}
