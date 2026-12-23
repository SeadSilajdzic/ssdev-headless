<?php

namespace Ssdev\Headless\Features\Shop\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Ssdev\Headless\Features\Shop\Cart;
use Ssdev\Headless\Features\Shop\CartLine;
use Ssdev\Headless\Features\Shop\ProductImages;
use Ssdev\Headless\Support\Money;

/**
 * @property Cart $resource
 */
final class CartResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'lines' => array_map($this->line(...), $this->resource->lines),
            'subtotal' => Money::fromCents($this->resource->subtotalInCents()),
            'currency' => config('headless.shop.currency'),
            // Something asked for is gone, or there is less of it.
            'is_adjusted' => $this->resource->isAdjusted,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function line(CartLine $line): array
    {
        $image = $line->variant->product->images->first();

        return [
            'variant_id' => $line->variant->id,
            'product' => $line->variant->product->name,
            'slug' => $line->variant->product->slug,
            'variant' => $line->variant->name,
            'image' => $image === null ? null : app(ProductImages::class)->url($image),
            'unit_price' => $line->variant->price,
            'quantity' => $line->quantity,
            'total' => Money::fromCents($line->totalInCents()),
        ];
    }
}
