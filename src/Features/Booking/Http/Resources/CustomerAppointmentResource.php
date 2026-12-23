<?php

namespace Ssdev\Headless\Features\Booking\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Ssdev\Headless\Features\Booking\Appointment;
use Ssdev\Headless\Features\Booking\BookingClock;
use Ssdev\Headless\Features\Booking\BookingRules;

/**
 * What the customer sees through their link; it leaves out staff IDs and their own contact details.
 *
 * @property Appointment $resource
 */
final class CustomerAppointmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'reference' => $this->resource->reference,
            'service' => $this->resource->service->name,
            'provider' => $this->resource->provider->name,
            'starts_at' => app(BookingClock::class)->local($this->resource->starts_at)->toIso8601String(),
            'ends_at' => app(BookingClock::class)->local($this->resource->ends_at)->toIso8601String(),
            'status' => $this->resource->status->value,
            'price' => $this->resource->price,
            'currency' => config('headless.booking.currency'),
            'customer_name' => $this->resource->customer_name,
            'can_cancel' => app(BookingRules::class)->customerMayCancel($this->resource),
        ];
    }
}
