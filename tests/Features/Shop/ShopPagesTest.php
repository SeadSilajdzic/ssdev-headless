<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Ssdev\Headless\Features\Shop\Category;
use Ssdev\Headless\Features\Shop\Order;
use Ssdev\Headless\Features\Shop\Product;
use Ssdev\Headless\Features\Shop\ShippingMethod;
use Ssdev\Headless\Features\Shop\ShopModule;
use Ssdev\Headless\Support\Flash;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\put;

beforeEach(fn () => Notification::fake());

it('publishes one migration', function () {
    expect((new ShopModule)->migrations()[ShopModule::MIGRATION])->toBeFile();
});

it('renders every page', function (string $route, string $page) {
    makeProduct();
    actingAs(shopAdmin())->get(route($route))->assertOk()->assertInertia(fn (AssertableInertia $inertia) => $inertia->component(headlessPage($page), false));
})->with([
    ['headless.shop.orders.index', 'Shop/Orders/Index'],
    ['headless.shop.products.index', 'Shop/Products/Index'],
    ['headless.shop.products.create', 'Shop/Products/Edit'],
    ['headless.shop.categories.index', 'Shop/Categories/Index'],
    ['headless.shop.shipping.index', 'Shop/Shipping/Index'],
    ['headless.shop.public.index', 'Shop/Public/Index'],
    ['headless.shop.public.cart.show', 'Shop/Public/Cart'],
]);

it('keeps guests and people without permission out', function () {
    get(route('headless.shop.products.index'))->assertRedirect(route('login'));
    actingAs(permittedUser())->get(route('headless.shop.products.index'))->assertForbidden();
    $viewer = permittedUser('shop.view');

    foreach (['orders.index', 'products.create', 'categories.index', 'shipping.index'] as $route) {
        actingAs($viewer)->get(route("headless.shop.{$route}"))->assertForbidden();
    }

    get(route('headless.shop.products.index'))->assertInertia(fn (AssertableInertia $page) => $page->where('can.edit', false));
    expect(navigationKeys($viewer))->toContain('shop-products')->not->toContain('shop-orders')
        ->and(navigationKeys(shopAdmin()))->toContain('shop-orders', 'shop-categories', 'shop-shipping');
});

it('saves products, images, categories and shipping from the pages', function () {
    Storage::fake('public');
    actingAs(shopAdmin());

    post(route('headless.shop.categories.store'), ['name' => 'Clothes'])->assertSessionHas(Flash::SUCCESS);
    $category = Category::query()->sole();
    put(route('headless.shop.categories.update', $category->id), ['name' => 'Wear'])->assertSessionHas(Flash::SUCCESS);
    post(route('headless.shop.products.store'), ['name' => 'Shirt', 'category_id' => $category->id, 'variants' => [['price' => '10', 'stock' => '']]])->assertSessionHasNoErrors();
    $product = Product::query()->sole();
    get(route('headless.shop.products.edit', $product->id))->assertInertia(fn (AssertableInertia $page) => $page->where('product.variants.0.stock', null)->where('product.category.name', 'Wear')->has('publicUrl'));
    post(route('headless.shop.products.images.store', $product->id), ['image' => UploadedFile::fake()->image('a.jpg')])->assertSessionHas(Flash::SUCCESS);
    $image = $product->images()->sole();
    put(route('headless.shop.products.images.first', [$product->id, $image->id]))->assertSessionHas(Flash::SUCCESS);
    get(route('headless.shop.public.products.show', 'shirt'))->assertInertia(fn (AssertableInertia $page) => $page->component(headlessPage('Shop/Public/Product'), false)->has('product.images', 1));
    $this->delete(route('headless.shop.products.images.destroy', [$product->id, $image->id]))->assertSessionHas(Flash::SUCCESS);
    put(route('headless.shop.products.update', $product->id), ['name' => 'Shirt', 'is_active' => false, 'variants' => [['id' => $product->variants()->sole()->id, 'price' => '11']]])->assertSessionHasNoErrors();
    get(route('headless.shop.products.edit', $product->id))->assertInertia(fn (AssertableInertia $page) => $page->where('publicUrl', null));
    $this->delete(route('headless.shop.products.destroy', $product->id))->assertRedirect(route('headless.shop.products.index'));
    $this->delete(route('headless.shop.categories.destroy', $category->id))->assertSessionHas(Flash::SUCCESS);

    post(route('headless.shop.shipping.store'), ['name' => 'Courier', 'price' => 5])->assertSessionHas(Flash::SUCCESS);
    $shipping = ShippingMethod::query()->sole();
    put(route('headless.shop.shipping.update', $shipping->id), ['name' => 'Post', 'price' => 4])->assertSessionHas(Flash::SUCCESS);
    $this->delete(route('headless.shop.shipping.destroy', $shipping->id))->assertSessionHas(Flash::SUCCESS);
});

it('handles an order from the pages', function () {
    $product = makeProduct();
    put(route('headless.shop.public.cart.update'), ['variant_id' => $product->variants[0]->id, 'quantity' => 1]);
    post(route('headless.shop.public.checkout.store'), checkoutFields(makeShipping()))->assertSessionHasNoErrors();
    $order = Order::query()->sole();
    actingAs(shopAdmin());

    get(route('headless.shop.orders.show', $order->id))->assertInertia(fn (AssertableInertia $page) => $page->component(headlessPage('Shop/Orders/Show'), false)->where('order.address', 'Main 1')->where('order.payment_method', 'Cash on delivery'));
    put(route('headless.shop.orders.status.update', $order->id), ['status' => 'processing'])->assertSessionHas(Flash::SUCCESS);
    post(route('headless.shop.orders.payment.store', $order->id))->assertSessionHas(Flash::SUCCESS);
    $this->delete(route('headless.shop.orders.payment.destroy', $order->id))->assertSessionHas(Flash::SUCCESS);
});

it('emails without broken texts', function () {
    $product = makeProduct([], [['name' => 'M', 'price' => 20], ['name' => 'L', 'price' => 21]]);
    put(route('headless.shop.public.cart.update'), ['variant_id' => $product->variants[0]->id, 'quantity' => 2]);
    post(route('headless.shop.public.checkout.store'), checkoutFields(makeShipping()));
    $order = Order::query()->with('lines')->sole();

    foreach (['OrderConfirmed', 'OrderShipped', 'OrderCancelled', 'OrderReceived'] as $class) {
        $mail = (new ("Ssdev\\Headless\\Features\\Shop\\Notifications\\{$class}")($order))->toMail(new stdClass);
        $text = implode('|', [$mail->subject, ...$mail->introLines, $mail->actionText]);
        expect($text)->not->toContain('headless::')->not->toMatch('/:[a-z]+/')->toContain('2 × Shirt (M): 40.00 EUR')->toContain('45.00 EUR')
            ->and($mail->actionUrl)->toStartWith('http');
    }
});
