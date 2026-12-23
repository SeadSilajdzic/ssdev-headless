<?php

use Illuminate\Support\Carbon;
use Ssdev\ApiContracts\Testing\InteractsWithApiContract;

use function Pest\Laravel\deleteJson;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\putJson;

uses(InteractsWithApiContract::class);

beforeEach(function () {
    Carbon::setTestNow('2027-03-01 06:00:00');
    config(['api-contract.snapshot_dir' => packageSnapshotDirectory(), 'api-contract.strict' => true]);
    $this->admin = apiAs(bookingAdmin());
    $this->service = makeService(['description' => 'Wash and cut']);
    $this->provider = makeProvider($this->service, ['user_id' => $this->admin->id]);
    $this->fields = ['service_id' => $this->service->id, 'provider_id' => $this->provider->id, 'starts_at' => '2027-03-02T09:00:00', 'customer_name' => 'Ada', 'customer_email' => 'ada@example.com', 'customer_phone' => '1', 'note' => 'Hi'];
});

it('staff booking endpoints match their contracts', function () {
    $appointment = postJson('/api/v1/booking/appointments', $this->fields)->assertCreated()->json();
    $url = "/api/v1/booking/appointments/{$appointment['data']['id']}";
    postJson('/api/v1/booking/time-off', ['provider_id' => $this->provider->id, 'starts_at' => '2027-05-01', 'ends_at' => '2027-05-02', 'reason' => 'Holiday'])->assertCreated();

    $this->assertMatchesApiContract('POST_api_v1_booking_appointments', $appointment);
    $this->assertMatchesApiContract('GET_api_v1_booking_appointments', getJson('/api/v1/booking/appointments')->assertOk()->json());
    $this->assertMatchesApiContract('GET_api_v1_booking_appointments_show', getJson($url)->assertOk()->json());
    $this->assertMatchesApiContract('PUT_api_v1_booking_appointments_show_status', putJson("{$url}/status", ['status' => 'cancelled'])->assertOk()->json());
    $this->assertMatchesApiContract('GET_api_v1_booking_services', getJson('/api/v1/booking/services')->assertOk()->json());
    $this->assertMatchesApiContract('GET_api_v1_booking_services_show', getJson("/api/v1/booking/services/{$this->service->id}")->assertOk()->json());
    $this->assertMatchesApiContract('GET_api_v1_booking_providers', getJson('/api/v1/booking/providers')->assertOk()->json());
    $this->assertMatchesApiContract('GET_api_v1_booking_providers_show', getJson("/api/v1/booking/providers/{$this->provider->id}")->assertOk()->json());
    $this->assertMatchesApiContract('GET_api_v1_booking_time_off', getJson('/api/v1/booking/time-off')->assertOk()->json());
});

it('public booking endpoints match their contracts', function () {
    $booking = ['service_id' => $this->service->id, 'starts_at' => '2027-03-03T09:00:00', 'name' => 'Ada', 'email' => 'ada@example.com'];

    $this->assertMatchesApiContract('GET_api_v1_booking_public_services', getJson('/api/v1/booking/public/services')->assertOk()->json());
    $this->assertMatchesApiContract('GET_api_v1_booking_public_availability', getJson("/api/v1/booking/public/availability?service={$this->service->id}&from=2027-03-02&days=1")->assertOk()->json());
    $created = postJson('/api/v1/booking/public/appointments', $booking)->assertCreated()->json();
    $this->assertMatchesApiContract('POST_api_v1_booking_public_appointments', $created);
    $this->assertMatchesApiContract('DELETE_api_v1_booking_public_appointments_show', deleteJson("/api/v1/booking/public/appointments/{$created['data']['reference']}")->assertOk()->json());
});
