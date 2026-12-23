<?php

namespace Ssdev\Headless\Features\Shop\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Ssdev\Headless\Features\Shop\Order;
use Ssdev\Headless\Features\Shop\OrderLine;
use Ssdev\Headless\Features\Shop\Payments\PaymentMethods;

/**
 * @property Order $resource
 */
final class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'number' => $this->resource->number,
            'status' => $this->resource->status->value,
            'paid_at' => $this->resource->paid_at?->toIso8601String(),
            'customer_name' => $this->resource->customer_name,
            'email' => $this->resource->email,
            'phone' => $this->resource->phone,
            'address' => $this->resource->address,
            'postal_code' => $this->resource->postal_code,
            'city' => $this->resource->city,
            'country' => $this->resource->country,
            'note' => $this->resource->note,
            'shipping_method' => $this->resource->shipping_method,
            'payment_method' => app(PaymentMethods::class)->labelOf($this->resource),
            'currency' => $this->resource->currency,
            'subtotal' => $this->resource->subtotal,
            'shipping' => $this->resource->shipping,
            'tax' => $this->resource->tax,
            'total' => $this->resource->total,
            'lines' => $this->resource->lines->map(fn (OrderLine $line) => $line->only(['product_name', 'variant_name', 'sku', 'unit_price', 'quantity', 'total']))->all(),
            'created_at' => $this->resource->created_at?->toIso8601String(),
        ];
    }
}
