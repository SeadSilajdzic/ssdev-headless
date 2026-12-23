<?php

namespace Ssdev\Headless\Features\Booking\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Ssdev\Headless\Features\Booking\Provider;
use Ssdev\Headless\Features\Booking\Service;
use Ssdev\Headless\Features\Booking\WorkingHours;
use Ssdev\Headless\Support\Records\ReferenceResource;

/**
 * @property Provider $resource
 */
final class ProviderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'name' => $this->resource->name,
            'user' => ReferenceResource::inline($this->resource->user),
            'is_active' => $this->resource->is_active,
            'services' => $this->resource->services->map(fn (Service $service) => ReferenceResource::inline($service))->all(),
            'hours' => $this->resource->workingHours->map(fn (WorkingHours $hours) => ['weekday' => $hours->weekday, 'starts_at' => $hours->starts_at, 'ends_at' => $hours->ends_at])->all(),
            'created_at' => $this->resource->created_at?->toIso8601String(),
        ];
    }
}
