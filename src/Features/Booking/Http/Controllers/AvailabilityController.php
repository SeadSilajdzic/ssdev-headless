<?php

namespace Ssdev\Headless\Features\Booking\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Ssdev\Headless\Features\Booking\Availability;
use Ssdev\Headless\Features\Booking\BookingClock;
use Ssdev\Headless\Features\Booking\Http\Requests\AvailabilityRequest;
use Ssdev\Headless\Features\Booking\ServiceRepository;

final class AvailabilityController
{
    public function __construct(
        private Availability $availability,
        private ServiceRepository $services,
        private BookingClock $clock,
    ) {}

    public function __invoke(AvailabilityRequest $request): JsonResponse
    {
        $service = $this->services->findBookableOrFail($request->serviceId());

        return response()->json(['data' => $this->availability->days($service, $request->providerId(), $request->from($this->clock), $request->days())]);
    }
}
