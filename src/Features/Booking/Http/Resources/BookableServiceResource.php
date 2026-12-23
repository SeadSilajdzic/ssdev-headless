<?php

namespace Ssdev\Headless\Features\Booking\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Ssdev\Headless\Features\Booking\Provider;
use Ssdev\Headless\Features\Booking\Service;
use Ssdev\Headless\Support\Records\ReferenceResource;

/**
 * @property Service $resource
 */
final class BookableServiceResource extends JsonResource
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
            'price' => $this->resource->price,
            'currency' => config('headless.booking.currency'),
            'providers' => $this->resource->providers->map(fn (Provider $provider) => ReferenceResource::inline($provider))->all(),
        ];
    }
}
