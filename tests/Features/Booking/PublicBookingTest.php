<?php

use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Ssdev\Headless\Features\Booking\Appointment;
use Ssdev\Headless\Features\Booking\AppointmentStatus;
use Ssdev\Headless\Features\Booking\Notifications\BookingCancelled;
use Ssdev\Headless\Features\Booking\Notifications\BookingConfirmed;
use Ssdev\Headless\Features\Booking\Notifications\ProviderBooked;
use Ssdev\Headless\Features\Booking\Notifications\ProviderCancelled;
use Workbench\App\Models\User;

use function Pest\Laravel\delete;
use function Pest\Laravel\deleteJson;
use function Pest\Laravel\from;
use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\post;
use function Pest\Laravel\postJson;

beforeEach(function () {
    Carbon::setTestNow('2027-03-01 06:00:00');
    Notification::fake();
    $this->service = makeService();
    $this->account = User::factory()->create();
    $this->ana = makeProvider($this->service, ['user_id' => $this->account->id]);
});

/**
 * @param  array<string, mixed>  $fields
 * @return array<string, mixed>
 */
function customerBooking(array $fields = []): array
{
    return ['service_id' => test()->service->id, 'starts_at' => '2027-03-02T09:00:00', 'name' => 'Ada', 'email' => 'ada@example.com', ...$fields];
}

function book(array $fields = []): TestResponse
{
    return postJson('/api/v1/booking/public/appointments', customerBooking($fields));
}

function wasMailed(string $address, string $notification): void
{
    Notification::assertSentOnDemand($notification, fn ($sent, array $channels, AnonymousNotifiable $to) => $to->routes['mail'] === $address);
}

it('books without an account and tells the customer and the provider', function () {
    $response = book()->assertCreated()->assertJsonPath('data.service', 'Haircut')->assertJsonPath('data.provider', 'Ana')->assertJsonPath('data.can_cancel', true);

    $appointment = Appointment::query()->sole();
    expect($response->json('data'))->not->toHaveKeys(['id', 'customer_email'])
        ->and($appointment->only(['status', 'price', 'customer_name']))->toBe(['status' => AppointmentStatus::Booked, 'price' => '25.00', 'customer_name' => 'Ada'])
        ->and($appointment->ends_at->toDateTimeString())->toBe('2027-03-02 10:00:00');
    wasMailed('ada@example.com', BookingConfirmed::class);
    wasMailed($this->account->email, ProviderBooked::class);
});

it('writes emails with the time in the booking timezone and the private link', function () {
    config(['headless.booking.timezone' => 'Europe/Sarajevo']);
    book(['starts_at' => '2027-03-02T09:00:00+01:00'])->assertCreated();
    $appointment = Appointment::query()->sole();

    $mail = (new BookingConfirmed($appointment))->toMail(new AnonymousNotifiable);
    expect($mail->subject)->toBe('Your appointment is booked: Haircut')
        ->and(implode(' ', $mail->introLines))->toContain('Hello Ada', 'Haircut with Ana', 'Tuesday, March 2, 2027 9:00 AM (CET)')
        ->and($mail->actionUrl)->toBe(route('headless.booking.public.show', $appointment->reference))
        ->and((new ProviderBooked($appointment))->toMail(new AnonymousNotifiable)->actionUrl)->toBe(route('headless.booking.appointments.show', $appointment->id));
});

it('never books the same time twice', function () {
    book()->assertCreated();

    book()->assertJsonValidationErrorFor('starts_at');
    book(['starts_at' => '2027-03-02T09:30:00'])->assertJsonValidationErrorFor('starts_at');
    book(['starts_at' => '2027-03-02T10:00:00'])->assertCreated();
    expect(Appointment::query()->count())->toBe(2);
});

it('gives an open choice to the least busy provider', function () {
    $emir = makeProvider($this->service, ['name' => 'Emir']);
    book(['starts_at' => '2027-03-02T11:00:00', 'provider_id' => $this->ana->id])->assertCreated();

    book()->assertCreated()->assertJsonPath('data.provider', 'Emir');
    book()->assertCreated()->assertJsonPath('data.provider', 'Ana');
    book(['provider_id' => $emir->id])->assertJsonValidationErrorFor('starts_at');
});

it('holds customers to the offered times', function (string $startsAt) {
    book(['starts_at' => $startsAt])->assertJsonValidationErrorFor('starts_at');
})->with([
    'outside working hours' => '2027-03-02T13:00:00',
    'too late to finish' => '2027-03-02T11:30:00',
    'between two slots' => '2027-03-02T09:07:00',
    'in the past' => '2027-02-01T09:00:00',
    'too far ahead' => '2028-03-02T09:00:00',
]);

it('validates the details', function () {
    book(['name' => '', 'email' => 'x', 'starts_at' => 'soon'])->assertJsonValidationErrors(['name', 'email', 'starts_at']);
    book(['service_id' => 999])->assertNotFound();
});

it('lets the holder of the link see and cancel the appointment', function () {
    $reference = book()->json('data.reference');
    getJson("/api/v1/booking/public/appointments/{$reference}")->assertOk()->assertJsonPath('data.customer_name', 'Ada');
    getJson('/api/v1/booking/public/appointments/'.str_repeat('a', 40))->assertNotFound();

    deleteJson("/api/v1/booking/public/appointments/{$reference}")->assertOk()->assertJsonPath('data.status', 'cancelled')->assertJsonPath('data.can_cancel', false);
    wasMailed('ada@example.com', BookingCancelled::class);
    wasMailed($this->account->email, ProviderCancelled::class);

    // Its time is free again.
    book()->assertCreated();
    deleteJson("/api/v1/booking/public/appointments/{$reference}")->assertJsonValidationErrorFor('appointment');
});

it('refuses to cancel at the last moment', function () {
    $reference = book()->json('data.reference');
    Carbon::setTestNow('2027-03-01 10:00:00');

    deleteJson("/api/v1/booking/public/appointments/{$reference}")->assertJsonValidationErrorFor('appointment');
});

it('keeps the booking when the mail server fails', function () {
    Notification::swap(new class
    {
        public function route(): never
        {
            throw new RuntimeException('No mail server');
        }
    });

    book()->assertCreated();
});

it('serves the pages to visitors', function () {
    get('/book')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->component(headlessPage('Booking/Public/Create'), false)->has('services', 1)->missing('services.0.buffer_minutes'));

    post('/book', customerBooking())->assertRedirect();
    $appointment = Appointment::query()->sole();
    get("/book/{$appointment->reference}")->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->component(headlessPage('Booking/Public/Show'), false)->missing('appointment.id')->missing('appointment.customer_email'));
    delete("/book/{$appointment->reference}")->assertRedirect();
    expect($appointment->fresh()->isCancelled())->toBeTrue();
});

it('stops bots and floods', function () {
    post('/book', customerBooking(['my_name' => 'bot']))->assertUnprocessable();
    config(['headless.rate_limits.bookings' => 2]);
    book()->assertCreated();
    book(['starts_at' => '2027-03-02T10:00:00'])->assertTooManyRequests();
    from('/book')->post('/book', customerBooking())->assertRedirect('/book')->assertSessionHasErrors('email');
});
