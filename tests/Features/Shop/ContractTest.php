<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Ssdev\ApiContracts\Testing\InteractsWithApiContract;
use Ssdev\Headless\Features\Shop\Category;
use Ssdev\Headless\Features\Shop\CategoryService;
use Ssdev\Headless\Features\Shop\Order;

use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\putJson;

uses(InteractsWithApiContract::class);

beforeEach(function () {
    Notification::fake();
    Storage::fake('public');
    config(['api-contract.snapshot_dir' => packageSnapshotDirectory(), 'api-contract.strict' => true, 'headless.shop.tax_rate' => 17, 'headless.shop.bank_details' => 'IBAN']);
    apiAs(shopAdmin());
    $category = app(CategoryService::class)->save(new Category, 'Clothes');
    $this->product = makeProduct(['category_id' => $category->id, 'description' => 'Soft'], [['name' => 'M', 'sku' => 'M1', 'price' => '20.00', 'stock' => 5]]);
    $this->shipping = makeShipping(['free_from' => '100.00']);
    $this->items = [['variant_id' => $this->product->variants[0]->id, 'quantity' => 1]];
    postJson("/api/v1/shop/products/{$this->product->id}/images", ['image' => UploadedFile::fake()->image('a.jpg')])->assertCreated();
});

it('staff shop endpoints match their contracts', function () {
    postJson('/api/v1/shop/public/orders', ['items' => $this->items, ...checkoutFields($this->shipping, ['phone' => '1', 'note' => 'Hi'])])->assertCreated();
    $order = '/api/v1/shop/orders/'.Order::query()->sole()->id;

    $this->assertMatchesApiContract('GET_api_v1_shop_products', getJson('/api/v1/shop/products')->assertOk()->json());
    $this->assertMatchesApiContract('GET_api_v1_shop_products_show', getJson("/api/v1/shop/products/{$this->product->id}")->assertOk()->json());
    $this->assertMatchesApiContract('GET_api_v1_shop_categories', getJson('/api/v1/shop/categories')->assertOk()->json());
    $this->assertMatchesApiContract('GET_api_v1_shop_shipping', getJson('/api/v1/shop/shipping')->assertOk()->json());
    $this->assertMatchesApiContract('POST_api_v1_shop_orders_show_payment', postJson("{$order}/payment")->assertOk()->json());
    $this->assertMatchesApiContract('GET_api_v1_shop_orders', getJson('/api/v1/shop/orders')->assertOk()->json());
    $this->assertMatchesApiContract('GET_api_v1_shop_orders_show', getJson($order)->assertOk()->json());
    $this->assertMatchesApiContract('PUT_api_v1_shop_orders_show_status', putJson("{$order}/status", ['status' => 'shipped'])->assertOk()->json());
});

it('public shop endpoints match their contracts', function () {
    $this->assertMatchesApiContract('GET_api_v1_shop_public_products', getJson('/api/v1/shop/public/products')->assertOk()->json());
    $this->assertMatchesApiContract('GET_api_v1_shop_public_products_show', getJson("/api/v1/shop/public/products/{$this->product->slug}")->assertOk()->json());
    $this->assertMatchesApiContract('GET_api_v1_shop_public_categories', getJson('/api/v1/shop/public/categories')->assertOk()->json());
    $this->assertMatchesApiContract('GET_api_v1_shop_public_checkout_options', getJson('/api/v1/shop/public/checkout-options')->assertOk()->json());
    $this->assertMatchesApiContract('POST_api_v1_shop_public_cart', postJson('/api/v1/shop/public/cart', ['items' => $this->items])->assertOk()->json());
    $created = postJson('/api/v1/shop/public/orders', ['items' => $this->items, ...checkoutFields($this->shipping, ['payment_method' => 'bank_transfer'])])->assertCreated()->json();
    $this->assertMatchesApiContract('POST_api_v1_shop_public_orders', $created);
    $this->assertMatchesApiContract('GET_api_v1_shop_public_orders_show', getJson("/api/v1/shop/public/orders/{$created['data']['reference']}")->assertOk()->json());
});
