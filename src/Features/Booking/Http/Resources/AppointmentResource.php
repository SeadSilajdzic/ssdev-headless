<?php

namespace Ssdev\Headless\Features\Booking\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Ssdev\Headless\Features\Booking\Appointment;
use Ssdev\Headless\Features\Booking\BookingClock;
use Ssdev\Headless\Support\Records\ReferenceResource;

/**
 * @property Appointment $resource
 */
final class AppointmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'service' => ReferenceResource::inline($this->resource->service),
            'provider' => ReferenceResource::inline($this->resource->provider),
            'starts_at' => app(BookingClock::class)->local($this->resource->starts_at)->toIso8601String(),
            'ends_at' => app(BookingClock::class)->local($this->resource->ends_at)->toIso8601String(),
            'status' => $this->resource->status->value,
            'price' => $this->resource->price,
            'currency' => config('headless.booking.currency'),
            'customer_name' => $this->resource->customer_name,
            'customer_email' => $this->resource->customer_email,
            'customer_phone' => $this->resource->customer_phone,
            'note' => $this->resource->note,
            'cancelled_at' => $this->resource->cancelled_at?->toIso8601String(),
            'created_at' => $this->resource->created_at?->toIso8601String(),
        ];
    }
}
