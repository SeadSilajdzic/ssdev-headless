<?php

namespace Ssdev\Headless\Features\Booking\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Ssdev\Headless\Features\Booking\AppointmentRepository;
use Ssdev\Headless\Features\Booking\AppointmentService;
use Ssdev\Headless\Features\Booking\BookingClock;
use Ssdev\Headless\Features\Booking\Http\Requests\BookAppointmentRequest;
use Ssdev\Headless\Features\Booking\Http\Resources\BookableServiceResource;
use Ssdev\Headless\Features\Booking\Http\Resources\CustomerAppointmentResource;
use Ssdev\Headless\Features\Booking\ServiceRepository;

final class PublicBookingController
{
    public function __construct(
        private ServiceRepository $services,
        private AppointmentRepository $appointments,
        private AppointmentService $service,
        private BookingClock $clock,
    ) {}

    public function services(): AnonymousResourceCollection
    {
        return BookableServiceResource::collection($this->services->bookable());
    }

    public function store(BookAppointmentRequest $request): JsonResponse
    {
        $appointment = $this->service->bookAsCustomer($this->services->findBookableOrFail($request->serviceId()), $request->providerId(), $request->startsAt($this->clock), $request->customer());

        return CustomerAppointmentResource::make($appointment)->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(string $reference): CustomerAppointmentResource
    {
        return CustomerAppointmentResource::make($this->appointments->findByReferenceOrFail($reference));
    }

    public function destroy(string $reference): CustomerAppointmentResource
    {
        return CustomerAppointmentResource::make($this->service->cancelAsCustomer($this->appointments->findByReferenceOrFail($reference)));
    }
}
