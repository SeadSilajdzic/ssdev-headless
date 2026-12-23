<?php

namespace Ssdev\Headless\Features\Booking\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Ssdev\Headless\Features\Booking\BookingClock;
use Ssdev\Headless\Features\Booking\TimeOff;
use Ssdev\Headless\Support\Records\ReferenceResource;

/**
 * @property TimeOff $resource
 */
final class TimeOffResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'provider' => ReferenceResource::inline($this->resource->provider),
            'starts_at' => app(BookingClock::class)->local($this->resource->starts_at)->toIso8601String(),
            'ends_at' => app(BookingClock::class)->local($this->resource->ends_at)->toIso8601String(),
            'reason' => $this->resource->reason,
        ];
    }
}
