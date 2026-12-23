<?php

use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia;
use Ssdev\Headless\Features\Booking\Appointment;
use Ssdev\Headless\Features\Booking\BookingModule;
use Ssdev\Headless\Features\Booking\TimeOff;
use Ssdev\Headless\Support\Flash;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

beforeEach(fn () => Carbon::setTestNow('2027-03-01 06:00:00'));

it('publishes one migration', function () {
    expect((new BookingModule)->migrations()[BookingModule::MIGRATION])->toBeFile();
});

it('renders every staff page', function (string $route, string $page) {
    makeProvider(makeService());
    actingAs(bookingAdmin())->get(route($route))->assertOk()->assertInertia(fn (AssertableInertia $inertia) => $inertia->component(headlessPage($page), false));
})->with([
    ['headless.booking.schedule', 'Booking/Schedule'],
    ['headless.booking.appointments.index', 'Booking/Appointments/Index'],
    ['headless.booking.appointments.create', 'Booking/Appointments/Create'],
    ['headless.booking.services.index', 'Booking/Services/Index'],
    ['headless.booking.services.create', 'Booking/Services/Edit'],
    ['headless.booking.providers.index', 'Booking/Providers/Index'],
    ['headless.booking.providers.create', 'Booking/Providers/Edit'],
    ['headless.booking.time-off.index', 'Booking/TimeOff/Index'],
]);

it('keeps guests and people without permission out', function () {
    get(route('headless.booking.schedule'))->assertRedirect(route('login'));
    actingAs(permittedUser())->get(route('headless.booking.schedule'))->assertForbidden();
    $viewer = permittedUser('booking.view');
    actingAs($viewer)->get(route('headless.booking.appointments.create'))->assertForbidden();
    actingAs($viewer)->get(route('headless.booking.services.index'))->assertForbidden();
    expect(navigationKeys($viewer))->toContain('booking-schedule')->not->toContain('booking-services')
        ->and(navigationKeys(bookingAdmin()))->toContain('booking-services', 'booking-providers', 'booking-time-off');
});

it('books, changes, cancels and deletes an appointment', function () {
    $service = makeService();
    $ana = makeProvider($service);
    actingAs(bookingAdmin());
    $fields = ['service_id' => $service->id, 'provider_id' => $ana->id, 'starts_at' => '2027-03-02T09:00', 'customer_name' => 'Ada'];

    $this->post(route('headless.booking.appointments.store'), $fields)->assertSessionHas(Flash::SUCCESS);
    $appointment = Appointment::query()->sole();
    get(route('headless.booking.appointments.show', $appointment->id))->assertInertia(fn (AssertableInertia $page) => $page->component(headlessPage('Booking/Appointments/Show'), false)->where('appointment.customer_name', 'Ada'));
    get(route('headless.booking.schedule', ['date' => '2027-03-02']))->assertInertia(fn (AssertableInertia $page) => $page->has('appointments', 1)->where('weekday', 2));
    $this->put(route('headless.booking.appointments.update', $appointment->id), [...$fields, 'customer_name' => 'Grace'])->assertSessionHasNoErrors();
    $this->put(route('headless.booking.appointments.status.update', $appointment->id), ['status' => 'cancelled'])->assertSessionHasNoErrors();
    expect($appointment->fresh()->customer_name)->toBe('Grace')->and($appointment->fresh()->isCancelled())->toBeTrue();
    $this->delete(route('headless.booking.appointments.destroy', $appointment->id))->assertRedirect(route('headless.booking.appointments.index'));
    expect(Appointment::query()->count())->toBe(0);
});

it('saves services, providers and time off from the pages', function () {
    actingAs(bookingAdmin());
    $service = makeService();
    $ana = makeProvider($service);

    $this->post(route('headless.booking.services.store'), ['name' => 'Shave', 'duration_minutes' => 20])->assertRedirect(route('headless.booking.services.index'));
    get(route('headless.booking.services.edit', $service->id))->assertInertia(fn (AssertableInertia $page) => $page->where('service.name', 'Haircut'));
    $this->put(route('headless.booking.services.update', $service->id), ['name' => 'Cut', 'duration_minutes' => 30])->assertSessionHasNoErrors();
    $this->post(route('headless.booking.providers.store'), ['name' => 'Emir'])->assertRedirect(route('headless.booking.providers.index'));
    get(route('headless.booking.providers.edit', $ana->id))->assertInertia(fn (AssertableInertia $page) => $page->has('provider.hours', 7));
    $this->put(route('headless.booking.providers.update', $ana->id), ['name' => 'Ana M.'])->assertSessionHasNoErrors();
    $this->post(route('headless.booking.time-off.store'), ['starts_at' => '2027-05-01T00:00', 'ends_at' => '2027-05-02T00:00'])->assertSessionHasNoErrors();
    $this->delete(route('headless.booking.time-off.destroy', TimeOff::query()->sole()->id))->assertSessionHas(Flash::SUCCESS);
    $this->delete(route('headless.booking.services.destroy', $service->id))->assertRedirect(route('headless.booking.services.index'));
    $this->delete(route('headless.booking.providers.destroy', $ana->id))->assertRedirect(route('headless.booking.providers.index'));
});
