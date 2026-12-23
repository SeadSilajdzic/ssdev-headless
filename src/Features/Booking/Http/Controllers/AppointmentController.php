<?php

namespace Ssdev\Headless\Features\Booking\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;
use Ssdev\Headless\Features\Booking\AppointmentRepository;
use Ssdev\Headless\Features\Booking\AppointmentService;
use Ssdev\Headless\Features\Booking\AppointmentStatus;
use Ssdev\Headless\Features\Booking\BookingClock;
use Ssdev\Headless\Features\Booking\Http\BookingAbilities;
use Ssdev\Headless\Features\Booking\Http\Requests\ChangeAppointmentStatusRequest;
use Ssdev\Headless\Features\Booking\Http\Requests\ListAppointmentsRequest;
use Ssdev\Headless\Features\Booking\Http\Requests\SaveAppointmentRequest;
use Ssdev\Headless\Features\Booking\Http\Resources\AppointmentResource;
use Ssdev\Headless\Features\Booking\Http\Resources\ProviderResource;
use Ssdev\Headless\Features\Booking\Http\Resources\ServiceResource;
use Ssdev\Headless\Features\Booking\ProviderRepository;
use Ssdev\Headless\Features\Booking\ServiceRepository;
use Ssdev\Headless\Http\Inertia\HeadlessPage;
use Ssdev\Headless\Support\Flash;
use Ssdev\Headless\Support\Records\ReferenceResource;

final class AppointmentController
{
    public function __construct(
        private AppointmentRepository $appointments,
        private AppointmentService $service,
        private ServiceRepository $services,
        private ProviderRepository $providers,
        private BookingClock $clock,
    ) {}

    public function index(ListAppointmentsRequest $request): Response
    {
        $appointments = $this->appointments->paginate([...$request->criteria(), $request->order()], $request->perPage())->withQueryString();

        return HeadlessPage::render('Booking/Appointments/Index', [
            'appointments' => AppointmentResource::collection($appointments)->response()->getData(true),
            'filters' => $request->filters(),
            'services' => ReferenceResource::collection($this->services->all())->resolve($request),
            'providers' => ReferenceResource::collection($this->providers->all())->resolve($request),
            'statuses' => array_column(AppointmentStatus::cases(), 'value'),
            'timezone' => $this->clock->timezone(),
            'can' => BookingAbilities::of($request),
            'indexUrl' => route('headless.booking.appointments.index'),
            'createUrl' => route('headless.booking.appointments.create'),
        ]);
    }

    public function create(Request $request): Response
    {
        return HeadlessPage::render('Booking/Appointments/Create', [
            ...$this->form($request),
            'preset' => ['date' => $request->string('date')->toString(), 'provider' => $request->integer('provider') ?: null],
            'indexUrl' => route('headless.booking.appointments.index'),
            'storeUrl' => route('headless.booking.appointments.store'),
        ]);
    }

    public function store(SaveAppointmentRequest $request): RedirectResponse
    {
        $appointment = $this->service->book($this->services->findOrFail($request->serviceId()), $request->providerId(), $request->startsAt($this->clock), $request->customer());

        return redirect()->route('headless.booking.appointments.show', $appointment->id)->with(Flash::SUCCESS, __('headless::booking.appointments.created'));
    }

    public function show(Request $request, string $appointment): Response
    {
        $found = $this->appointments->findOrFail($appointment);

        return HeadlessPage::render('Booking/Appointments/Show', [
            ...$this->form($request),
            'appointment' => AppointmentResource::make($found)->resolve($request),
            'statuses' => array_column(AppointmentStatus::cases(), 'value'),
            'can' => BookingAbilities::of($request),
            'indexUrl' => route('headless.booking.appointments.index'),
            'scheduleUrl' => route('headless.booking.schedule', ['date' => $this->clock->local($found->starts_at)->toDateString()]),
            'updateUrl' => route('headless.booking.appointments.update', $found->id),
            'statusUrl' => route('headless.booking.appointments.status.update', $found->id),
            'deleteUrl' => route('headless.booking.appointments.destroy', $found->id),
        ]);
    }

    public function update(SaveAppointmentRequest $request, string $appointment): RedirectResponse
    {
        $this->service->update($this->appointments->findOrFail($appointment), $this->services->findOrFail($request->serviceId()), $request->providerId(), $request->startsAt($this->clock), $request->customer());

        return back()->with(Flash::SUCCESS, __('headless::booking.appointments.updated'));
    }

    public function changeStatus(ChangeAppointmentStatusRequest $request, string $appointment): RedirectResponse
    {
        $this->service->changeStatus($this->appointments->findOrFail($appointment), $request->status());

        return back()->with(Flash::SUCCESS, __('headless::booking.appointments.status_changed'));
    }

    public function destroy(string $appointment): RedirectResponse
    {
        $this->service->delete($this->appointments->findOrFail($appointment));

        return redirect()->route('headless.booking.appointments.index')->with(Flash::SUCCESS, __('headless::booking.appointments.deleted'));
    }

    /**
     * @return array<string, mixed>
     */
    private function form(Request $request): array
    {
        return [
            'services' => ServiceResource::collection($this->services->all())->resolve($request),
            'providers' => ProviderResource::collection($this->providers->all())->resolve($request),
            'timezone' => $this->clock->timezone(),
            'availabilityUrl' => route('headless.booking.availability'),
        ];
    }
}
