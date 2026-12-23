<?php

namespace Ssdev\Headless\Features\Shop;

final class CartBuilder
{
    public function __construct(private ProductRepository $products) {}

    /**
     * @param  array<int, int>  $quantities  keyed by variant
     */
    public function build(array $quantities): Cart
    {
        $variants = $this->products->buyableVariants(array_keys($quantities));
        $lines = [];
        $isAdjusted = false;

        foreach ($quantities as $id => $quantity) {
            $variant = $variants->get($id);
            $available = $variant === null ? 0 : min($quantity, $variant->stock ?? $quantity);
            $isAdjusted = $isAdjusted || $available < $quantity;

            if ($variant !== null && $available > 0) {
                $lines[] = new CartLine($variant, $available);
            }
        }

        return new Cart($lines, $isAdjusted);
    }
}
