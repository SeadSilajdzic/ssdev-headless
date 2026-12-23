<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Ssdev\Headless\Features\Shop\CartBuilder;
use Ssdev\Headless\Features\Shop\Category;
use Ssdev\Headless\Features\Shop\CategoryService;
use Ssdev\Headless\Features\Shop\CheckoutService;
use Ssdev\Headless\Features\Shop\CustomerAddress;
use Ssdev\Headless\Features\Shop\Notifications\OrderReceived;
use Ssdev\Headless\Features\Shop\Order;
use Ssdev\Headless\Features\Shop\OrderService;
use Ssdev\Headless\Features\Shop\OrderStatus;
use Ssdev\Headless\Features\Shop\Payments\CashOnDelivery;
use Ssdev\Headless\Features\Shop\ProductImages;
use Ssdev\Headless\Features\Shop\ShippingMethod;
use Ssdev\Headless\Features\Tenancy\Tenant;
use Ssdev\Headless\Features\Tenancy\TenantDeletionService;
use Ssdev\Headless\Features\Tenancy\TenantOwnerPermissions;
use Ssdev\Headless\Permissions\PermissionSynchronizer;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\putJson;

beforeEach(function () {
    Notification::fake();
    Storage::fake('public');
    app(PermissionSynchronizer::class)->sync();
    $this->acme = makeTenant('acme');
    $this->globex = makeTenant('globex');
    $this->owner = tenantUser($this->acme);
    $this->acme->execute(fn () => app(TenantOwnerPermissions::class)->grant($this->owner));
});

function placedOrder(Tenant $tenant): Order
{
    return $tenant->execute(function (): Order {
        $category = app(CategoryService::class)->save(new Category, 'Clothes');
        $product = makeProduct(['category_id' => $category->id]);
        app(ProductImages::class)->add($product, UploadedFile::fake()->image('a.jpg'));
        $cart = app(CartBuilder::class)->build([$product->variants[0]->id => 1]);

        return app(CheckoutService::class)->place($cart, new CustomerAddress('Ada', 'ada@example.com', null, 'x', '1', 'c', 'd', null), makeShipping(), new CashOnDelivery, null);
    });
}

it('hides another tenant\'s shop and refuses links to it', function () {
    $theirs = placedOrder($this->globex);
    $line = $theirs->lines->sole();
    $theirProduct = DB::table('shop_products')->value('id');
    $theirCategory = DB::table('shop_categories')->value('id');
    $theirShipping = DB::table('shop_shipping_methods')->value('id');
    apiAs($this->owner);
    $url = fn (string $path): string => tenantUrl($this->acme, "api/v1/shop/{$path}");

    foreach (['products', 'categories', 'shipping', 'orders', 'public/products', 'public/categories'] as $list) {
        getJson($url($list))->assertOk()->assertJsonCount(0, 'data');
    }

    foreach (["products/{$theirProduct}", "orders/{$theirs->id}", "public/orders/{$theirs->reference}", 'public/products/shirt'] as $path) {
        getJson($url($path))->assertNotFound();
    }

    putJson($url("orders/{$theirs->id}/status"), ['status' => 'cancelled'])->assertNotFound();
    postJson($url('products'), ['name' => 'X', 'category_id' => $theirCategory, 'variants' => [['id' => $line->variant_id, 'price' => 1]]])->assertJsonValidationErrors(['category_id', 'variants.0.id']);
    postJson($url('public/orders'), ['items' => [['variant_id' => $line->variant_id, 'quantity' => 1]], ...checkoutFields(new ShippingMethod), 'shipping_method_id' => $theirShipping])->assertJsonValidationErrorFor('shipping_method_id');
});

it('numbers orders and names addresses per tenant', function () {
    $first = placedOrder($this->acme);
    $second = placedOrder($this->globex);

    expect([$first->number, $second->number])->toBe([1, 1]);
    get(tenantUrl($this->acme, 'shop/products/shirt'))->assertOk();
    get(tenantUrl($this->globex, 'shop/products/shirt'))->assertOk();
    get(tenantUrl($this->globex, "shop/orders/{$second->reference}"))->assertOk();
    get(tenantUrl($this->acme, "shop/orders/{$second->reference}"))->assertNotFound();
});

it('tells only the tenant\'s own staff about an order', function () {
    placedOrder($this->acme);
    placedOrder($this->globex);

    Notification::assertSentOnDemand(OrderReceived::class, fn ($notification, array $channels, object $to) => $to->routes['mail'] === $this->owner->email);
    Notification::assertSentOnDemandTimes(OrderReceived::class, 1);
});

it('returns goods only to the tenant\'s own stock', function () {
    $order = placedOrder($this->acme);
    placedOrder($this->globex);

    $this->acme->execute(fn () => app(OrderService::class)->changeStatus($order, OrderStatus::Cancelled));

    expect(DB::table('shop_variants')->where('tenant_id', $this->acme->id)->value('stock'))->toBe(5)
        ->and(DB::table('shop_variants')->where('tenant_id', $this->globex->id)->value('stock'))->toBe(4);
});

it('deletes a tenant\'s shop and images with the tenant and nobody else\'s', function () {
    placedOrder($this->acme);
    placedOrder($this->globex);

    app(TenantDeletionService::class)->delete(tenantsManager(), $this->acme);

    foreach (['shop_categories', 'shop_products', 'shop_variants', 'shop_images', 'shop_shipping_methods', 'shop_orders', 'shop_order_lines'] as $table) {
        expect(DB::table($table)->pluck('tenant_id')->unique()->all())->toBe([$this->globex->id]);
    }
    expect(Storage::disk('public')->allFiles())->toBe([DB::table('shop_images')->value('path')]);
});
