<?php

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Ssdev\Headless\Features\Booking\Appointment;
use Ssdev\Headless\Features\Booking\AppointmentService;
use Ssdev\Headless\Features\Booking\CustomerDetails;
use Ssdev\Headless\Features\Booking\TimeOff;
use Ssdev\Headless\Features\Tenancy\Tenant;
use Ssdev\Headless\Features\Tenancy\TenantDeletionService;
use Ssdev\Headless\Features\Tenancy\TenantOwnerPermissions;
use Ssdev\Headless\Permissions\PermissionSynchronizer;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

beforeEach(function () {
    Carbon::setTestNow('2027-03-01 06:00:00');
    Notification::fake();
    app(PermissionSynchronizer::class)->sync();
    $this->acme = makeTenant('acme');
    $this->globex = makeTenant('globex');
    $this->owner = tenantUser($this->acme);
    $this->acme->execute(fn () => app(TenantOwnerPermissions::class)->grant($this->owner));
});

function bookedAppointment(Tenant $tenant): Appointment
{
    return $tenant->execute(function (): Appointment {
        $service = makeService();
        $provider = makeProvider($service);
        TimeOff::query()->create(['starts_at' => '2027-05-01', 'ends_at' => '2027-05-02']);

        return app(AppointmentService::class)->book($service, $provider->id, now()->toImmutable()->addDay(), new CustomerDetails('Ada', null, null, null));
    });
}

it('hides another tenant\'s calendar and refuses links to it', function () {
    $theirs = bookedAppointment($this->globex);
    apiAs($this->owner);
    $url = fn (string $path): string => tenantUrl($this->acme, "api/v1/booking/{$path}");

    foreach (['appointments', 'services', 'providers', 'time-off', 'public/services'] as $list) {
        getJson($url($list))->assertOk()->assertJsonCount(0, 'data');
    }

    getJson($url("appointments/{$theirs->id}"))->assertNotFound();
    getJson($url("public/appointments/{$theirs->reference}"))->assertNotFound();
    getJson($url("public/availability?service={$theirs->service_id}"))->assertNotFound();
    postJson($url('appointments'), ['service_id' => $theirs->service_id, 'provider_id' => $theirs->provider_id, 'starts_at' => '2027-03-05T10:00', 'customer_name' => 'Eve'])->assertJsonValidationErrors(['service_id', 'provider_id']);
    postJson($url('providers'), ['name' => 'X', 'services' => [$theirs->service_id]])->assertJsonValidationErrorFor('services.0');
});

it('serves the booking page on the tenant\'s own address', function () {
    $theirs = bookedAppointment($this->globex);

    get(tenantUrl($this->globex, 'book'))->assertOk();
    get(tenantUrl($this->globex, "book/{$theirs->reference}"))->assertOk();
    get(tenantUrl($this->acme, "book/{$theirs->reference}"))->assertNotFound();
});

it('deletes a tenant\'s calendar with the tenant and nobody else\'s', function () {
    bookedAppointment($this->acme);
    bookedAppointment($this->globex);

    app(TenantDeletionService::class)->delete(tenantsManager(), $this->acme);

    foreach (['booking_services', 'booking_providers', 'booking_working_hours', 'booking_time_off', 'booking_appointments'] as $table) {
        expect(DB::table($table)->pluck('tenant_id')->unique()->all())->toBe([$this->globex->id]);
    }
    expect(DB::table('booking_provider_service')->count())->toBe(1);
});
