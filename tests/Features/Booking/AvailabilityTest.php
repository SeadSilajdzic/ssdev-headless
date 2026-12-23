<?php

use Illuminate\Support\Carbon;
use Ssdev\Headless\Features\Booking\TimeOff;

use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

beforeEach(function () {
    // A Monday.
    Carbon::setTestNow('2027-03-01 06:00:00');
    config(['headless.booking.slot_minutes' => 30]);
    $this->service = makeService();
    $this->ana = makeProvider($this->service);
});

/**
 * @return list<string> start times of the day as HH:MM
 */
function freeTimes(int $serviceId, string $date, ?int $providerId = null): array
{
    $url = '/api/v1/booking/public/availability?'.http_build_query(['service' => $serviceId, 'provider' => $providerId, 'from' => $date, 'days' => 1]);

    return array_map(fn (string $slot) => substr($slot, 11, 5), getJson($url)->assertOk()->assertJsonPath('data.0.date', $date)->json('data.0.slots'));
}

function bookPublicly(int $serviceId, string $startsAt, ?int $providerId = null): void
{
    postJson('/api/v1/booking/public/appointments', ['service_id' => $serviceId, 'provider_id' => $providerId, 'starts_at' => $startsAt, 'name' => 'Ada', 'email' => 'ada@example.com'])->assertCreated();
}

it('offers what fits in the working hours', function () {
    expect(freeTimes($this->service->id, '2027-03-02'))->toBe(['09:00', '09:30', '10:00', '10:30', '11:00']);
});

it('returns a week of days by default', function () {
    getJson("/api/v1/booking/public/availability?service={$this->service->id}")->assertOk()->assertJsonCount(7, 'data')->assertJsonPath('data.0.date', '2027-03-01');
});

it('leaves out what overlaps an appointment or its break', function () {
    $this->service->update(['buffer_minutes' => 30]);
    bookPublicly($this->service->id, '2027-03-02T09:00:00');

    // Taken until 10:00 and kept free until 10:30.
    expect(freeTimes($this->service->id, '2027-03-02'))->toBe(['10:30', '11:00']);
});

it('leaves out time off of the provider and of everyone', function () {
    TimeOff::query()->create(['provider_id' => $this->ana->id, 'starts_at' => '2027-03-02 09:00:00', 'ends_at' => '2027-03-02 10:00:00']);
    TimeOff::query()->create(['starts_at' => '2027-03-03 00:00:00', 'ends_at' => '2027-03-04 00:00:00']);

    expect(freeTimes($this->service->id, '2027-03-02'))->toBe(['10:00', '10:30', '11:00'])
        ->and(freeTimes($this->service->id, '2027-03-03'))->toBe([])
        ->and(freeTimes($this->service->id, '2027-03-04'))->toHaveCount(5);
});

it('respects the notice and the furthest day', function () {
    config(['headless.booking.min_notice_minutes' => 240, 'headless.booking.max_days_ahead' => 5]);

    // It is 06:00, so 10:00 is the first start.
    expect(freeTimes($this->service->id, '2027-03-01'))->toBe(['10:00', '10:30', '11:00'])
        ->and(freeTimes($this->service->id, '2027-02-28'))->toBe([])
        ->and(freeTimes($this->service->id, '2027-03-06'))->toHaveCount(5)
        ->and(freeTimes($this->service->id, '2027-03-07'))->toBe([]);
});

it('joins the free times of everyone who offers the service', function () {
    $emir = makeProvider($this->service, ['name' => 'Emir']);
    $hidden = makeProvider($this->service, ['name' => 'Hidden', 'is_active' => false]);
    bookPublicly($this->service->id, '2027-03-02T09:00:00', $this->ana->id);

    expect(freeTimes($this->service->id, '2027-03-02'))->toContain('09:00')
        ->and(freeTimes($this->service->id, '2027-03-02', $this->ana->id))->not->toContain('09:00')
        ->and(freeTimes($this->service->id, '2027-03-02', $emir->id))->toContain('09:00')
        ->and(freeTimes($this->service->id, '2027-03-02', $hidden->id))->toBe([]);
});

it('reads working hours in the booking timezone, also across a clock change', function () {
    config(['headless.booking.timezone' => 'Europe/Sarajevo']);
    $slot = fn (string $date) => getJson("/api/v1/booking/public/availability?service={$this->service->id}&from={$date}&days=1")->json('data.0.slots.0');

    expect($slot('2027-03-27'))->toBe('2027-03-27T09:00:00+01:00')
        ->and($slot('2027-03-28'))->toBe('2027-03-28T09:00:00+02:00');

    // Stored in the application's timezone, and taken when asked for in the other.
    bookPublicly($this->service->id, '2027-03-28T09:00:00+02:00');
    $this->assertDatabaseHas('booking_appointments', ['starts_at' => '2027-03-28 07:00:00']);
    expect(freeTimes($this->service->id, '2027-03-28'))->toBe(['10:00', '10:30', '11:00']);
});

it('hides services that are off or unknown', function () {
    $hidden = makeService(['is_active' => false]);

    getJson("/api/v1/booking/public/availability?service={$hidden->id}")->assertNotFound();
    getJson('/api/v1/booking/public/availability?service=999')->assertNotFound();
    getJson('/api/v1/booking/public/availability?service=x&days=99&from=soon')->assertJsonValidationErrors(['service', 'days', 'from']);
    getJson('/api/v1/booking/public/services')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.providers', [['id' => $this->ana->id, 'name' => 'Ana']]);
});
