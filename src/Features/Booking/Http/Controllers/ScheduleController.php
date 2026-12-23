<?php

namespace Ssdev\Headless\Features\Booking\Http\Controllers;

use Inertia\Response;
use Ssdev\Headless\Features\Booking\AppointmentRepository;
use Ssdev\Headless\Features\Booking\BookingClock;
use Ssdev\Headless\Features\Booking\Http\BookingAbilities;
use Ssdev\Headless\Features\Booking\Http\Requests\ShowScheduleRequest;
use Ssdev\Headless\Features\Booking\Http\Resources\AppointmentResource;
use Ssdev\Headless\Features\Booking\Http\Resources\ProviderResource;
use Ssdev\Headless\Features\Booking\Http\Resources\TimeOffResource;
use Ssdev\Headless\Features\Booking\ProviderRepository;
use Ssdev\Headless\Features\Booking\TimeOffRepository;
use Ssdev\Headless\Http\Inertia\HeadlessPage;

final class ScheduleController
{
    public function __construct(
        private AppointmentRepository $appointments,
        private ProviderRepository $providers,
        private TimeOffRepository $timeOff,
        private BookingClock $clock,
    ) {}

    public function __invoke(ShowScheduleRequest $request): Response
    {
        $day = $request->day($this->clock);

        return HeadlessPage::render('Booking/Schedule', [
            'date' => $day->toDateString(),
            'today' => $this->clock->today()->toDateString(),
            'weekday' => $day->dayOfWeekIso,
            'timezone' => $this->clock->timezone(),
            'providers' => ProviderResource::collection($this->providers->all())->resolve($request),
            'appointments' => AppointmentResource::collection($this->appointments->startingOn($day))->resolve($request),
            'timeOff' => TimeOffResource::collection($this->timeOff->between($day, $day->addDay())->load('provider'))->resolve($request),
            'can' => BookingAbilities::of($request),
            'scheduleUrl' => route('headless.booking.schedule'),
            'appointmentsUrl' => route('headless.booking.appointments.index'),
            'createUrl' => route('headless.booking.appointments.create'),
            'publicUrl' => config('headless.booking.public') ? route('headless.booking.public.create') : null,
        ]);
    }
}
