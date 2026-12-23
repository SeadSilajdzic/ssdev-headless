<?php

namespace Ssdev\Headless\Features\Booking\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;
use Ssdev\Headless\Features\Booking\BookingClock;
use Ssdev\Headless\Features\Booking\Http\Requests\SaveTimeOffRequest;
use Ssdev\Headless\Features\Booking\Http\Resources\TimeOffResource;
use Ssdev\Headless\Features\Booking\ProviderRepository;
use Ssdev\Headless\Features\Booking\TimeOff;
use Ssdev\Headless\Features\Booking\TimeOffRepository;
use Ssdev\Headless\Http\Inertia\HeadlessPage;
use Ssdev\Headless\Support\Flash;
use Ssdev\Headless\Support\Records\ReferenceResource;

final class TimeOffController
{
    public function __construct(
        private TimeOffRepository $timeOff,
        private ProviderRepository $providers,
        private BookingClock $clock,
    ) {}

    public function index(Request $request): Response
    {
        return HeadlessPage::render('Booking/TimeOff/Index', [
            'timeOff' => TimeOffResource::collection($this->timeOff->upcoming())->response()->getData(true),
            'providers' => ReferenceResource::collection($this->providers->all())->resolve($request),
            'timezone' => $this->clock->timezone(),
            'indexUrl' => route('headless.booking.time-off.index'),
        ]);
    }

    public function store(SaveTimeOffRequest $request): RedirectResponse
    {
        TimeOff::query()->create($request->fields($this->clock));

        return back()->with(Flash::SUCCESS, __('headless::booking.time_off.created'));
    }

    public function destroy(string $timeOff): RedirectResponse
    {
        $this->timeOff->findOrFail($timeOff)->delete();

        return back()->with(Flash::SUCCESS, __('headless::booking.time_off.deleted'));
    }
}
