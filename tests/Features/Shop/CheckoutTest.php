<?php

use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia;
use Ssdev\Headless\Features\Shop\CartBuilder;
use Ssdev\Headless\Features\Shop\CheckoutService;
use Ssdev\Headless\Features\Shop\CustomerAddress;
use Ssdev\Headless\Features\Shop\Notifications\OrderConfirmed;
use Ssdev\Headless\Features\Shop\Notifications\OrderReceived;
use Ssdev\Headless\Features\Shop\Order;
use Ssdev\Headless\Features\Shop\OrderService;
use Ssdev\Headless\Features\Shop\Payments\CashOnDelivery;
use Ssdev\Headless\Features\Shop\Payments\PaymentMethod;
use Ssdev\Headless\Features\Shop\SessionCart;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\post;
use function Pest\Laravel\postJson;
use function Pest\Laravel\put;

beforeEach(fn () => Notification::fake());

/**
 * @return array<string, mixed>
 */
function apiOrder(array $items, array $fields): array
{
    return ['items' => $items, ...$fields];
}

final class CardPayment implements PaymentMethod
{
    public static bool $isDown = false;

    public function key(): string
    {
        return 'card';
    }

    public function label(): string
    {
        return 'Card';
    }

    public function isAvailable(): bool
    {
        return true;
    }

    public function instructions(Order $order): ?string
    {
        return null;
    }

    public function isOnline(): bool
    {
        return true;
    }

    public function paymentUrl(Order $order): string
    {
        throw_if(self::$isDown, RuntimeException::class, 'The payment service is down.');

        return "https://pay.example.com/{$order->number}?amount={$order->total}";
    }
}

it('takes an order from the cart to the confirmation', function () {
    config(['headless.shop.tax_rate' => 17]);
    $staff = shopAdmin();
    permittedUser('shop.view');
    $shirt = makeProduct([], [['name' => 'M', 'price' => '19.90', 'stock' => 5, 'sku' => 'M1'], ['name' => 'L', 'price' => '21.00']]);
    $shipping = makeShipping();

    post(route('headless.shop.public.cart.store'), ['variant_id' => $shirt->variants[0]->id, 'quantity' => 2])->assertRedirect();
    post(route('headless.shop.public.cart.store'), ['variant_id' => $shirt->variants[0]->id, 'quantity' => 1])->assertRedirect();
    get(route('headless.shop.public.checkout.show'))->assertInertia(fn (AssertableInertia $page) => $page->component(headlessPage('Shop/Public/Checkout'), false)->where('cart.subtotal', '59.70')->has('paymentMethods', 1));

    $response = post(route('headless.shop.public.checkout.store'), checkoutFields($shipping, ['total' => '64.70']));
    $order = Order::query()->sole();

    $response->assertRedirect(route('headless.shop.public.orders.show', $order->reference));
    expect($order->only(['number', 'subtotal', 'shipping', 'total', 'tax']))->toBe(['number' => 1, 'subtotal' => '59.70', 'shipping' => '5.00', 'total' => '64.70', 'tax' => '9.40'])
        ->and($shirt->variants[0]->fresh()->stock)->toBe(2)
        ->and(app(SessionCart::class)->count())->toBe(0);
    get(route('headless.shop.public.orders.show', $order->reference))->assertInertia(fn (AssertableInertia $page) => $page->where('order.lines.0.quantity', 3)->missing('order.email')->missing('order.address')->where('payUrl', null));
    Notification::assertSentOnDemand(OrderConfirmed::class, fn ($notification, array $channels, object $to) => $to->routes['mail'] === 'ada@example.com');
    Notification::assertSentOnDemandTimes(OrderReceived::class, 1);
    Notification::assertSentOnDemand(OrderReceived::class, fn ($notification, array $channels, object $to) => $to->routes['mail'] === $staff->email);
});

it('never takes a price from the customer', function () {
    $shirt = makeProduct();
    $items = [['variant_id' => $shirt->variants[0]->id, 'quantity' => 1, 'price' => '0.01', 'unit_price' => '0.01']];

    postJson('/api/v1/shop/public/orders', apiOrder($items, checkoutFields(makeShipping(), ['subtotal' => '0.01'])))->assertCreated()->assertJsonPath('data.total', '25.00');
    postJson('/api/v1/shop/public/orders', apiOrder($items, checkoutFields(makeShipping(), ['total' => '0.01'])))->assertJsonValidationErrorFor('total');
    expect(Order::query()->count())->toBe(1);
});

it('refuses what is hidden, unknown, not offered or more than there is', function () {
    $shirt = makeProduct();
    $hidden = makeProduct(['is_active' => false]);
    $shipping = makeShipping();
    $off = makeShipping(['is_active' => false]);
    $order = fn (int $variant, int $quantity = 1, array $fields = []) => postJson('/api/v1/shop/public/orders', apiOrder([['variant_id' => $variant, 'quantity' => $quantity]], checkoutFields($shipping, $fields)));
    config(['headless.rate_limits.orders' => 100]);

    $order($hidden->variants[0]->id)->assertJsonValidationErrorFor('items');
    $order(999)->assertJsonValidationErrorFor('items');
    $order($shirt->variants[0]->id, 6)->assertJsonValidationErrorFor('items');
    $order($shirt->variants[0]->id, -1)->assertJsonValidationErrorFor('items.0.quantity');
    $order($shirt->variants[0]->id, 1, ['shipping_method_id' => $off->id])->assertJsonValidationErrorFor('shipping_method_id');
    // Bank transfer waits for the bank details.
    $order($shirt->variants[0]->id, 1, ['payment_method' => 'bank_transfer'])->assertJsonValidationErrorFor('payment_method');
    $order($shirt->variants[0]->id, 1, ['payment_method' => ['x']])->assertJsonValidationErrorFor('payment_method');
    expect(Order::query()->count())->toBe(0)->and($shirt->variants[0]->fresh()->stock)->toBe(5);

    getJson("/api/v1/shop/public/products/{$hidden->slug}")->assertNotFound();
    get(route('headless.shop.public.products.show', $hidden->slug))->assertNotFound();
    post(route('headless.shop.public.cart.store'), ['variant_id' => $hidden->variants[0]->id, 'quantity' => 1])->assertNotFound();
});

it('leaves no trace of an order that sells out halfway', function () {
    $first = makeProduct();
    $second = makeProduct(['name' => 'Hat'], [['price' => '10.00', 'stock' => 1]]);
    $cart = app(CartBuilder::class)->build([$first->variants[0]->id => 1, $second->variants[0]->id => 1]);
    // Someone else buys the last hat after this cart was priced.
    $second->variants[0]->update(['stock' => 0]);

    expect(fn () => app(CheckoutService::class)->place($cart, new CustomerAddress('A', 'a@example.com', null, 'x', '1', 'c', 'd', null), makeShipping(), new CashOnDelivery, null))
        ->toThrow(ValidationException::class);
    expect(Order::query()->count())->toBe(0)->and($first->variants[0]->fresh()->stock)->toBe(5);
});

it('tells the visitor once when the cart had to change', function () {
    $shirt = makeProduct();
    put(route('headless.shop.public.cart.update'), ['variant_id' => $shirt->variants[0]->id, 'quantity' => 9]);

    get(route('headless.shop.public.checkout.show'))->assertRedirect(route('headless.shop.public.cart.show'));
    get(route('headless.shop.public.cart.show'))->assertInertia(fn (AssertableInertia $page) => $page->where('cart.is_adjusted', true)->where('cart.lines.0.quantity', 5));
    get(route('headless.shop.public.cart.show'))->assertInertia(fn (AssertableInertia $page) => $page->where('cart.is_adjusted', false));
    put(route('headless.shop.public.cart.update'), ['variant_id' => $shirt->variants[0]->id, 'quantity' => 0]);
    get(route('headless.shop.public.cart.show'))->assertInertia(fn (AssertableInertia $page) => $page->has('cart.lines', 0));
    post(route('headless.shop.public.checkout.store'), checkoutFields(makeShipping()))->assertSessionHasErrors('items');
});

it('waives shipping from the set amount', function () {
    $shirt = makeProduct();
    $shipping = makeShipping(['free_from' => '40.00']);

    foreach ([1 => '25.00', 2 => '40.00'] as $quantity => $total) {
        postJson('/api/v1/shop/public/orders', apiOrder([['variant_id' => $shirt->variants[0]->id, 'quantity' => $quantity]], checkoutFields($shipping)))->assertJsonPath('data.total', $total);
    }
});

it('sends the customer to an online payment and survives when it is down', function () {
    config(['headless.shop.payment_methods' => [CardPayment::class]]);
    CardPayment::$isDown = false;
    $shirt = makeProduct();
    $fields = apiOrder([['variant_id' => $shirt->variants[0]->id, 'quantity' => 1]], checkoutFields(makeShipping(), ['payment_method' => 'card']));

    $reference = postJson('/api/v1/shop/public/orders', $fields)->assertCreated()->assertJsonPath('payment_url', 'https://pay.example.com/1?amount=25.00')->json('data.reference');
    post(route('headless.shop.public.orders.pay', $reference))->assertRedirect('https://pay.example.com/1?amount=25.00');

    app(OrderService::class)->markPaid(Order::query()->sole());
    postJson("/api/v1/shop/public/orders/{$reference}/pay")->assertOk()->assertJsonPath('payment_url', null);
    post(route('headless.shop.public.orders.pay', $reference))->assertRedirect(route('headless.shop.public.orders.show', $reference));

    CardPayment::$isDown = true;
    postJson('/api/v1/shop/public/orders', $fields)->assertCreated()->assertJsonPath('payment_url', null);
});

it('shows the bank details with the order number', function () {
    config(['headless.shop.bank_details' => 'IBAN BA39 1234']);
    $shirt = makeProduct();

    $instructions = postJson('/api/v1/shop/public/orders', apiOrder([['variant_id' => $shirt->variants[0]->id, 'quantity' => 1]], checkoutFields(makeShipping(), ['payment_method' => 'bank_transfer'])))->assertCreated()->json('data.payment_instructions');

    expect($instructions)->toContain('IBAN BA39 1234')->toContain('1');
    Notification::assertSentOnDemand(OrderConfirmed::class, fn (OrderConfirmed $mail) => in_array('IBAN BA39 1234', $mail->toMail(new stdClass)->introLines, true));
});

it('stops bots and floods', function () {
    config(['headless.rate_limits.orders' => 2]);
    $shirt = makeProduct();
    $fields = checkoutFields(makeShipping());
    put(route('headless.shop.public.cart.update'), ['variant_id' => $shirt->variants[0]->id, 'quantity' => 1]);

    post(route('headless.shop.public.checkout.store'), [...$fields, config('headless.honeypot.field') => 'bot']);
    expect(Order::query()->count())->toBe(0);
    post(route('headless.shop.public.checkout.store'), $fields)->assertSessionHasNoErrors();
    post(route('headless.shop.public.checkout.store'), $fields)->assertSessionHasErrors('email');
    postJson('/api/v1/shop/public/orders', $fields)->assertTooManyRequests();
});

it('keeps the size of a cart within bounds', function () {
    foreach (range(1, SessionCart::MAX_LINES) as $variant) {
        app(SessionCart::class)->set($variant, 1);
    }

    put(route('headless.shop.public.cart.update'), ['variant_id' => 999, 'quantity' => 1])->assertSessionHasErrors('variant_id');
});
