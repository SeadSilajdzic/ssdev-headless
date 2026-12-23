<?php

namespace Ssdev\Headless\Features\Booking\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;
use Ssdev\Headless\Features\Booking\AppointmentRepository;
use Ssdev\Headless\Features\Booking\AppointmentService;
use Ssdev\Headless\Features\Booking\BookingClock;
use Ssdev\Headless\Features\Booking\Http\Requests\BookAppointmentRequest;
use Ssdev\Headless\Features\Booking\Http\Resources\BookableServiceResource;
use Ssdev\Headless\Features\Booking\Http\Resources\CustomerAppointmentResource;
use Ssdev\Headless\Features\Booking\ServiceRepository;
use Ssdev\Headless\Http\Inertia\HeadlessPage;
use Ssdev\Headless\Support\Flash;

/**
 * The pages for customers, who need no account; the reference in the link opens their one appointment.
 */
final class PublicBookingController
{
    public function __construct(
        private ServiceRepository $services,
        private AppointmentRepository $appointments,
        private AppointmentService $service,
        private BookingClock $clock,
    ) {}

    public function create(Request $request): Response
    {
        return HeadlessPage::render('Booking/Public/Create', [
            'services' => BookableServiceResource::collection($this->services->bookable())->resolve($request),
            'today' => $this->clock->today()->toDateString(),
            'lastDay' => $this->clock->today()->addDays((int) config('headless.booking.max_days_ahead'))->toDateString(),
            'timezone' => $this->clock->timezone(),
            'availabilityUrl' => route('headless.booking.public.availability'),
            'storeUrl' => route('headless.booking.public.store'),
        ]);
    }

    public function store(BookAppointmentRequest $request): RedirectResponse
    {
        $appointment = $this->service->bookAsCustomer($this->services->findBookableOrFail($request->serviceId()), $request->providerId(), $request->startsAt($this->clock), $request->customer());

        return redirect()->route('headless.booking.public.show', $appointment->reference)->with(Flash::SUCCESS, __('headless::booking.public.booked'));
    }

    public function show(Request $request, string $reference): Response
    {
        return HeadlessPage::render('Booking/Public/Show', [
            'appointment' => CustomerAppointmentResource::make($this->appointments->findByReferenceOrFail($reference))->resolve($request),
            'timezone' => $this->clock->timezone(),
            'bookUrl' => route('headless.booking.public.create'),
            'cancelUrl' => route('headless.booking.public.destroy', $reference),
        ]);
    }

    public function destroy(string $reference): RedirectResponse
    {
        $this->service->cancelAsCustomer($this->appointments->findByReferenceOrFail($reference));

        return back()->with(Flash::SUCCESS, __('headless::booking.public.cancelled'));
    }
}
