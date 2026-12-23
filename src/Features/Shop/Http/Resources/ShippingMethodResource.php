<?php

namespace Ssdev\Headless\Features\Shop\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Ssdev\Headless\Features\Shop\ShippingMethod;

/**
 * @property ShippingMethod $resource
 */
final class ShippingMethodResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'name' => $this->resource->name,
            'price' => $this->resource->price,
            'free_from' => $this->resource->free_from,
            'currency' => config('headless.shop.currency'),
            'is_active' => $this->resource->is_active,
        ];
    }
}
