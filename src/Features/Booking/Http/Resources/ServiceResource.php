<?php

namespace Ssdev\Headless\Features\Booking\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Ssdev\Headless\Features\Booking\Service;

/**
 * @property Service $resource
 */
final class ServiceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'name' => $this->resource->name,
            'description' => $this->resource->description,
            'duration_minutes' => $this->resource->duration_minutes,
            'buffer_minutes' => $this->resource->buffer_minutes,
            'price' => $this->resource->price,
            'currency' => config('headless.booking.currency'),
            'is_active' => $this->resource->is_active,
            'created_at' => $this->resource->created_at?->toIso8601String(),
        ];
    }
}
