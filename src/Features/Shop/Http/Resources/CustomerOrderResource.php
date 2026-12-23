<?php

namespace Ssdev\Headless\Features\Shop\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Ssdev\Headless\Features\Shop\Order;
use Ssdev\Headless\Features\Shop\OrderLine;
use Ssdev\Headless\Features\Shop\Payments\PaymentMethods;

/**
 * What the customer sees through their link; it leaves out their own contact details and address.
 *
 * @property Order $resource
 */
final class CustomerOrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $payment = app(PaymentMethods::class)->of($this->resource);

        return [
            'reference' => $this->resource->reference,
            'number' => $this->resource->number,
            'status' => $this->resource->status->value,
            'is_paid' => $this->resource->paid_at !== null,
            'shipping_method' => $this->resource->shipping_method,
            'payment_method' => app(PaymentMethods::class)->labelOf($this->resource),
            'payment_instructions' => $this->resource->isAwaitingPayment() ? $payment?->instructions($this->resource) : null,
            'currency' => $this->resource->currency,
            'subtotal' => $this->resource->subtotal,
            'shipping' => $this->resource->shipping,
            'tax' => $this->resource->tax,
            'total' => $this->resource->total,
            'lines' => $this->resource->lines->map(fn (OrderLine $line) => $line->only(['product_name', 'variant_name', 'unit_price', 'quantity', 'total']))->all(),
            'created_at' => $this->resource->created_at?->toIso8601String(),
        ];
    }
}
