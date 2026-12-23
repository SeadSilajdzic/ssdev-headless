<?php

namespace Ssdev\Headless\Features\Shop;

use Ssdev\Headless\Support\Money;

final class CartLine
{
    public function __construct(
        public readonly Variant $variant,
        public readonly int $quantity,
    ) {}

    public function totalInCents(): int
    {
        return Money::toCents($this->variant->price) * $this->quantity;
    }
}
