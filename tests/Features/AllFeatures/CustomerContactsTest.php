<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Ssdev\Headless\Features\Booking\AppointmentService;
use Ssdev\Headless\Features\Booking\CustomerDetails;
use Ssdev\Headless\Features\Crm\Contact;
use Ssdev\Headless\Features\Crm\CrmServiceProvider;
use Ssdev\Headless\Features\Shop\CartBuilder;
use Ssdev\Headless\Features\Shop\CheckoutService;
use Ssdev\Headless\Features\Shop\CustomerAddress;
use Ssdev\Headless\Features\Shop\Events\OrderPlaced;
use Ssdev\Headless\Features\Shop\Order;
use Ssdev\Headless\Features\Shop\Payments\CashOnDelivery;

beforeEach(fn () => Notification::fake());

function orderAs(string $name, string $email, ?string $phone = null): Order
{
    $cart = app(CartBuilder::class)->build([makeProduct()->variants[0]->id => 1]);

    return app(CheckoutService::class)->place($cart, new CustomerAddress($name, $email, $phone, 'Main 1', '71000', 'Sarajevo', 'Bosnia', null), makeShipping(), new CashOnDelivery, null);
}

function appointmentFor(string $name, ?string $email = null, ?string $phone = null): void
{
    $service = makeService();

    app(AppointmentService::class)->book($service, makeProvider($service)->id, now()->addDay()->toImmutable(), new CustomerDetails($name, $email, $phone, null));
}

it('adds whoever orders or books to the contacts', function () {
    orderAs('Ada', 'ada@example.com', '061 111');
    appointmentFor('Grace', 'grace@example.com');

    expect(Contact::query()->orderBy('id')->get()->map->only(['name', 'email', 'phone'])->all())->toBe([
        ['name' => 'Ada', 'email' => 'ada@example.com', 'phone' => '061 111'],
        ['name' => 'Grace', 'email' => 'grace@example.com', 'phone' => null],
    ]);
});

it('neither repeats nor changes a contact it knows by email', function () {
    Contact::query()->create(['name' => 'Ada Lovelace', 'email' => 'Ada@Example.com']);

    orderAs('Someone else', 'ADA@example.com', '061 999');
    appointmentFor('Ada', 'ada@example.com');

    expect(Contact::query()->sole()->only(['name', 'phone']))->toBe(['name' => 'Ada Lovelace', 'phone' => null]);
});

it('goes by the phone without an email, and skips a bare name', function () {
    appointmentFor('Ada', phone: '061 111');
    appointmentFor('Ada', phone: '061 111');
    appointmentFor('Walk-in');

    expect(Contact::query()->pluck('name')->all())->toBe(['Ada']);
});

it('keeps the contacts of each tenant apart', function () {
    $acme = makeTenant('acme');
    $globex = makeTenant('globex');

    $acme->execute(fn () => orderAs('Ada', 'ada@example.com'));
    $globex->execute(fn () => orderAs('Ada', 'ada@example.com'));

    expect($acme->execute(fn () => Contact::query()->count()))->toBe(1)
        ->and($globex->execute(fn () => Contact::query()->count()))->toBe(1)
        ->and(Contact::query()->count())->toBe(0);
});

it('takes the order even when the contact cannot be saved', function () {
    Contact::saving(fn () => DB::table('missing_table')->count());

    $order = DB::transaction(fn () => orderAs('Ada', 'ada@example.com'));

    expect($order->fresh())->not->toBeNull()->and(Contact::query()->exists())->toBeFalse();
});

it('adds nobody when it is turned off', function () {
    config(['headless.crm.contacts_from_customers' => false]);
    Event::forget(OrderPlaced::class);
    app()->call([new CrmServiceProvider(app()), 'boot']);

    orderAs('Ada', 'ada@example.com');

    expect(Contact::query()->exists())->toBeFalse();
});
