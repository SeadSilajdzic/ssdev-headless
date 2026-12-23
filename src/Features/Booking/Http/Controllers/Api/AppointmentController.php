<?php

namespace Ssdev\Headless\Features\Booking\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Ssdev\Headless\Features\Booking\AppointmentRepository;
use Ssdev\Headless\Features\Booking\AppointmentService;
use Ssdev\Headless\Features\Booking\BookingClock;
use Ssdev\Headless\Features\Booking\Http\Requests\ChangeAppointmentStatusRequest;
use Ssdev\Headless\Features\Booking\Http\Requests\ListAppointmentsRequest;
use Ssdev\Headless\Features\Booking\Http\Requests\SaveAppointmentRequest;
use Ssdev\Headless\Features\Booking\Http\Resources\AppointmentResource;
use Ssdev\Headless\Features\Booking\ServiceRepository;

final class AppointmentController
{
    public function __construct(
        private AppointmentRepository $appointments,
        private AppointmentService $service,
        private ServiceRepository $services,
        private BookingClock $clock,
    ) {}

    public function index(ListAppointmentsRequest $request): AnonymousResourceCollection
    {
        return AppointmentResource::collection($this->appointments->paginate([...$request->criteria(), $request->order()], $request->perPage())->withQueryString());
    }

    public function store(SaveAppointmentRequest $request): JsonResponse
    {
        $appointment = $this->service->book($this->services->findOrFail($request->serviceId()), $request->providerId(), $request->startsAt($this->clock), $request->customer());

        return AppointmentResource::make($appointment)->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(string $appointment): AppointmentResource
    {
        return AppointmentResource::make($this->appointments->findOrFail($appointment));
    }

    public function update(SaveAppointmentRequest $request, string $appointment): AppointmentResource
    {
        return AppointmentResource::make($this->service->update($this->appointments->findOrFail($appointment), $this->services->findOrFail($request->serviceId()), $request->providerId(), $request->startsAt($this->clock), $request->customer()));
    }

    public function changeStatus(ChangeAppointmentStatusRequest $request, string $appointment): AppointmentResource
    {
        return AppointmentResource::make($this->service->changeStatus($this->appointments->findOrFail($appointment), $request->status()));
    }

    public function destroy(string $appointment): Response
    {
        $this->service->delete($this->appointments->findOrFail($appointment));

        return response()->noContent();
    }
}
