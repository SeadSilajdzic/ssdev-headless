<?php

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Ssdev\Headless\Features\Booking\Appointment;
use Ssdev\Headless\Features\Booking\Notifications\BookingCancelled;
use Ssdev\Headless\Features\Booking\Notifications\BookingConfirmed;
use Ssdev\Headless\Features\Booking\Notifications\BookingRescheduled;
use Ssdev\Headless\Features\Booking\Provider;
use Ssdev\Headless\Features\Booking\TimeOff;
use Workbench\App\Models\User;

use function Pest\Laravel\deleteJson;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\putJson;

beforeEach(function () {
    Carbon::setTestNow('2027-03-01 06:00:00');
    Notification::fake();
    $this->service = makeService();
    $this->ana = makeProvider($this->service);
});

/**
 * @param  array<string, mixed>  $fields
 * @return array<string, mixed>
 */
function staffAppointment(array $fields = []): array
{
    return ['service_id' => test()->service->id, 'provider_id' => test()->ana->id, 'starts_at' => '2027-03-02T20:00:00', 'customer_name' => 'Ada', ...$fields];
}

it('needs the matching permission for every route', function (string $method, string $path, array $permissions) {
    $url = '/api/v1/booking/'.$path;

    $this->json($method, $url)->assertUnauthorized();
    apiAs(permittedUser());
    $this->json($method, $url)->assertForbidden();

    if ($permissions !== []) {
        apiAs(permittedUser('booking.view'));
        $this->json($method, $url)->assertForbidden();
    }

    apiAs(permittedUser('booking.view', ...$permissions));
    expect($this->json($method, $url)->status())->toBeIn([200, 404, 422]);
})->with([
    ['GET', 'availability', []],
    ['GET', 'appointments', []],
    ['GET', 'appointments/1', []],
    ['POST', 'appointments', ['booking.edit']],
    ['PUT', 'appointments/1', ['booking.edit']],
    ['PUT', 'appointments/1/status', ['booking.edit']],
    ['DELETE', 'appointments/1', ['booking.delete']],
    ['GET', 'services', []],
    ['POST', 'services', ['booking.settings']],
    ['PUT', 'services/99', ['booking.settings']],
    ['DELETE', 'services/99', ['booking.settings']],
    ['GET', 'providers', []],
    ['POST', 'providers', ['booking.settings']],
    ['PUT', 'providers/99', ['booking.settings']],
    ['DELETE', 'providers/99', ['booking.settings']],
    ['GET', 'time-off', []],
    ['POST', 'time-off', ['booking.settings']],
    ['DELETE', 'time-off/99', ['booking.settings']],
]);

it('lets staff book outside working hours but never over an appointment', function () {
    apiAs(bookingAdmin());

    $id = postJson('/api/v1/booking/appointments', staffAppointment())->assertCreated()->json('data.id');
    Notification::assertNothingSent();
    postJson('/api/v1/booking/appointments', staffAppointment(['starts_at' => '2027-03-02T20:30:00']))->assertJsonValidationErrorFor('starts_at');
    putJson("/api/v1/booking/appointments/{$id}", staffAppointment(['starts_at' => '2027-03-02T20:30:00', 'note' => 'Late']))->assertOk()->assertJsonPath('data.note', 'Late');
    Notification::assertNothingSent();
});

it('emails the customer about a new time, but not about a corrected note', function () {
    apiAs(bookingAdmin());
    $fields = staffAppointment(['customer_email' => 'ada@example.com']);
    $id = postJson('/api/v1/booking/appointments', $fields)->assertCreated()->json('data.id');
    Notification::assertSentOnDemand(BookingConfirmed::class);

    putJson("/api/v1/booking/appointments/{$id}", [...$fields, 'note' => 'Window seat'])->assertOk();
    Notification::assertSentOnDemandTimes(BookingRescheduled::class, 0);
    putJson("/api/v1/booking/appointments/{$id}", [...$fields, 'starts_at' => '2027-03-02T21:00:00'])->assertOk()->assertJsonPath('data.ends_at', '2027-03-02T22:00:00+00:00');
    Notification::assertSentOnDemandTimes(BookingRescheduled::class, 1);
});

it('keeps the booked length and price until the service changes', function () {
    apiAs(bookingAdmin());
    $id = postJson('/api/v1/booking/appointments', staffAppointment())->json('data.id');
    $this->service->update(['duration_minutes' => 30, 'price' => '99.00']);
    $other = makeService(['duration_minutes' => 15, 'price' => null]);

    putJson("/api/v1/booking/appointments/{$id}", staffAppointment(['starts_at' => '2027-03-03T10:00:00']))->assertJsonPath('data.price', '25.00')->assertJsonPath('data.ends_at', '2027-03-03T11:00:00+00:00');
    putJson("/api/v1/booking/appointments/{$id}", staffAppointment(['starts_at' => '2027-03-03T10:00:00', 'service_id' => $other->id]))->assertJsonPath('data.price', null)->assertJsonPath('data.ends_at', '2027-03-03T10:15:00+00:00');
});

it('changes the status and guards a time given up', function () {
    apiAs(bookingAdmin());
    $id = postJson('/api/v1/booking/appointments', staffAppointment(['customer_email' => 'ada@example.com']))->json('data.id');
    $status = fn (string $value) => putJson("/api/v1/booking/appointments/{$id}/status", ['status' => $value]);

    $status('completed')->assertOk()->assertJsonPath('data.status', 'completed');
    $status('cancelled')->assertOk()->assertJsonPath('data.cancelled_at', now()->toIso8601String());
    Notification::assertSentOnDemand(BookingCancelled::class);
    $status('booked')->assertOk()->assertJsonPath('data.cancelled_at', null);

    $status('cancelled');
    postJson('/api/v1/booking/appointments', staffAppointment(['customer_name' => 'Grace']))->assertCreated();
    $status('booked')->assertJsonValidationErrorFor('starts_at');
    $status('nope')->assertJsonValidationErrorFor('status');
    deleteJson("/api/v1/booking/appointments/{$id}")->assertNoContent();
});

it('does not write to customers about the past', function () {
    apiAs(bookingAdmin());
    $id = postJson('/api/v1/booking/appointments', staffAppointment(['customer_email' => 'ada@example.com', 'starts_at' => '2027-02-01T10:00:00']))->assertCreated()->json('data.id');
    putJson("/api/v1/booking/appointments/{$id}/status", ['status' => 'cancelled'])->assertOk();

    Notification::assertNothingSent();
});

it('filters, searches and sorts appointments', function () {
    apiAs(bookingAdmin());
    foreach (['Ada' => '2027-03-02T20:00:00', 'Grace' => '2027-03-03T20:00:00', 'Linus' => '2027-03-04T20:00:00'] as $name => $startsAt) {
        postJson('/api/v1/booking/appointments', staffAppointment(['customer_name' => $name, 'starts_at' => $startsAt]))->assertCreated();
    }
    $id = Appointment::query()->where('customer_name', 'Linus')->sole()->id;
    putJson("/api/v1/booking/appointments/{$id}/status", ['status' => 'no_show']);
    $names = fn (string $query) => getJson('/api/v1/booking/appointments?'.$query)->assertOk()->json('data.*.customer_name');

    expect($names(''))->toBe(['Linus', 'Grace', 'Ada'])
        ->and($names('direction=asc'))->toBe(['Ada', 'Grace', 'Linus'])
        ->and($names('search=gra'))->toBe(['Grace'])
        ->and($names('from=2027-03-03&to=2027-03-03'))->toBe(['Grace'])
        ->and($names('status=no_show'))->toBe(['Linus'])
        ->and($names("provider={$this->ana->id}&service=999"))->toBe([]);
});

it('manages services and refuses to lose booked ones', function () {
    apiAs(bookingAdmin());
    $id = postJson('/api/v1/booking/services', ['name' => 'Shave', 'duration_minutes' => 20])->assertCreated()->assertJsonPath('data.is_active', true)->assertJsonPath('data.buffer_minutes', 0)->json('data.id');
    putJson("/api/v1/booking/services/{$id}", ['name' => 'Shave', 'duration_minutes' => 25, 'is_active' => false])->assertOk()->assertJsonPath('data.is_active', false);
    deleteJson("/api/v1/booking/services/{$id}")->assertNoContent();
    postJson('/api/v1/booking/services', ['name' => '', 'duration_minutes' => 1, 'price' => '1.999'])->assertJsonValidationErrors(['name', 'duration_minutes', 'price']);

    postJson('/api/v1/booking/appointments', staffAppointment())->assertCreated();
    deleteJson("/api/v1/booking/services/{$this->service->id}")->assertJsonValidationErrorFor('service');
    deleteJson("/api/v1/booking/providers/{$this->ana->id}")->assertJsonValidationErrorFor('provider');
});

it('manages providers with their services and hours', function () {
    $admin = apiAs(bookingAdmin());
    $fields = ['name' => 'Room 1', 'user_id' => $admin->id, 'services' => [$this->service->id], 'hours' => [['weekday' => 1, 'starts_at' => '13:00', 'ends_at' => '17:00'], ['weekday' => 1, 'starts_at' => '08:00', 'ends_at' => '12:00']]];

    $id = postJson('/api/v1/booking/providers', $fields)->assertCreated()->assertJsonPath('data.hours.0.starts_at', '08:00')->assertJsonPath('data.services.0.name', 'Haircut')->assertJsonPath('data.user.id', $admin->id)->json('data.id');
    putJson("/api/v1/booking/providers/{$id}", ['name' => 'Room 2'])->assertOk()->assertJsonPath('data.hours', [])->assertJsonPath('data.services', [])->assertJsonPath('data.user', null);
    TimeOff::query()->create(['provider_id' => $id, 'starts_at' => '2027-04-01', 'ends_at' => '2027-04-02']);
    deleteJson("/api/v1/booking/providers/{$id}")->assertNoContent();
    expect(TimeOff::query()->count())->toBe(0);
});

it('refuses hours that make no sense and people without access', function () {
    apiAs(bookingAdmin());
    $save = fn (array $fields) => postJson('/api/v1/booking/providers', ['name' => 'X', ...$fields]);

    $save(['hours' => [['weekday' => 1, 'starts_at' => '08:00', 'ends_at' => '12:00'], ['weekday' => 1, 'starts_at' => '11:00', 'ends_at' => '13:00']]])->assertJsonValidationErrorFor('hours');
    $save(['hours' => [['weekday' => 8, 'starts_at' => '12:00', 'ends_at' => '08:00']]])->assertJsonValidationErrors(['hours.0.weekday', 'hours.0.ends_at']);
    $save(['hours' => ['x', ['weekday' => [], 'starts_at' => []]]])->assertUnprocessable();
    $save(['services' => [999], 'user_id' => User::factory()->create()->id])->assertJsonValidationErrors(['services.0', 'user_id']);
});

it('adds time off and lists what is not over yet', function () {
    apiAs(bookingAdmin());
    TimeOff::query()->create(['starts_at' => '2027-01-01', 'ends_at' => '2027-01-02']);

    $id = postJson('/api/v1/booking/time-off', ['provider_id' => $this->ana->id, 'starts_at' => '2027-05-01T00:00', 'ends_at' => '2027-05-03T00:00', 'reason' => 'Holiday'])->assertCreated()->assertJsonPath('data.provider.name', 'Ana')->json('data.id');
    getJson('/api/v1/booking/time-off')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $id);
    postJson('/api/v1/booking/time-off', ['starts_at' => '2027-05-03', 'ends_at' => '2027-05-01', 'provider_id' => 999])->assertJsonValidationErrors(['ends_at', 'provider_id']);
    deleteJson("/api/v1/booking/time-off/{$id}")->assertNoContent();
});

it('keeps the provider when their account goes', function () {
    $this->ana->update(['user_id' => User::factory()->create()->id]);
    $this->ana->user->forceDelete();

    expect(Provider::query()->findOrFail($this->ana->id)->user_id)->toBeNull();
});
