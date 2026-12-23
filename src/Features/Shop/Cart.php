<?php

namespace Ssdev\Headless\Features\Shop;

/**
 * What someone wants to buy, priced from the database and never from what the browser sent.
 */
final class Cart
{
    /**
     * @param  list<CartLine>  $lines
     */
    public function __construct(
        public readonly array $lines,
        // Something was dropped or lowered because it is gone or there is less of it.
        public readonly bool $isAdjusted = false,
    ) {}

    public function isEmpty(): bool
    {
        return $this->lines === [];
    }

    public function subtotalInCents(): int
    {
        return array_sum(array_map(fn (CartLine $line) => $line->totalInCents(), $this->lines));
    }
}
