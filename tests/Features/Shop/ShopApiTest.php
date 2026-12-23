<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Ssdev\Headless\Features\Shop\Category;
use Ssdev\Headless\Features\Shop\CategoryService;
use Ssdev\Headless\Features\Shop\Image;
use Ssdev\Headless\Features\Shop\Notifications\OrderCancelled;
use Ssdev\Headless\Features\Shop\Notifications\OrderShipped;
use Ssdev\Headless\Features\Shop\Order;
use Ssdev\Headless\Features\Shop\Product;
use Ssdev\Headless\Features\Shop\Variant;

use function Pest\Laravel\deleteJson;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\putJson;

beforeEach(function () {
    Notification::fake();
    Storage::fake('public');
});

function placeOrder(Product $product, int $quantity = 1): Order
{
    config(['headless.rate_limits.orders' => 1000]);
    postJson('/api/v1/shop/public/orders', ['items' => [['variant_id' => $product->variants[0]->id, 'quantity' => $quantity]], ...checkoutFields(makeShipping())])->assertCreated();

    return Order::query()->latest('id')->firstOrFail();
}

it('needs a permission for every staff endpoint', function (string $method, string $path, array $permissions) {
    $this->json($method, "/api/v1/shop/{$path}")->assertUnauthorized();
    apiAs(permittedUser());
    $this->json($method, "/api/v1/shop/{$path}")->assertForbidden();
    apiAs(permittedUser(...$permissions));
    $this->json($method, "/api/v1/shop/{$path}")->assertForbidden();
})->with([
    ['GET', 'products', []],
    ['GET', 'categories', []],
    ['GET', 'orders', ['shop.view', 'shop.edit', 'shop.settings']],
    ['GET', 'orders/1', ['shop.view']],
    ['PUT', 'orders/1/status', ['shop.view', 'shop.edit']],
    ['POST', 'orders/1/payment', ['shop.view', 'shop.edit']],
    ['DELETE', 'orders/1/payment', ['shop.view', 'shop.edit']],
    ['POST', 'products', ['shop.view', 'shop.orders', 'shop.settings']],
    ['PUT', 'products/1', ['shop.view', 'shop.orders']],
    ['DELETE', 'products/1', ['shop.view', 'shop.orders']],
    ['POST', 'products/1/images', ['shop.view', 'shop.orders']],
    ['PUT', 'products/1/images/1/first', ['shop.view']],
    ['DELETE', 'products/1/images/1', ['shop.view']],
    ['POST', 'categories', ['shop.view', 'shop.settings']],
    ['PUT', 'categories/1', ['shop.view']],
    ['DELETE', 'categories/1', ['shop.view']],
    ['POST', 'shipping', ['shop.view', 'shop.edit', 'shop.orders']],
    ['PUT', 'shipping/1', ['shop.view', 'shop.edit']],
    ['DELETE', 'shipping/1', ['shop.view', 'shop.edit']],
]);

it('keeps the stock that was sold while someone edited the product', function () {
    apiAs(shopAdmin());
    $id = postJson('/api/v1/shop/products', ['name' => 'Shirt', 'variants' => [['name' => 'M', 'price' => 20, 'stock' => 5], ['name' => 'L', 'price' => 21]]])->assertCreated()->json('data.id');
    [$medium, $large] = Variant::query()->orderBy('position')->get()->all();
    $medium->decrement('stock', 2);

    putJson("/api/v1/shop/products/{$id}", ['name' => 'Blue shirt', 'variants' => [['id' => $large->id, 'name' => 'L', 'price' => 22], ['id' => $medium->id, 'name' => 'M', 'price' => 20]]])
        ->assertOk()
        ->assertJsonPath('data.slug', 'shirt')
        ->assertJsonPath('data.variants.0.name', 'L')
        ->assertJsonPath('data.variants.1.stock', 3);
    putJson("/api/v1/shop/products/{$id}", ['name' => 'Blue shirt', 'variants' => [['id' => $medium->id, 'price' => 20, 'stock' => 9]]])->assertOk()->assertJsonCount(1, 'data.variants')->assertJsonPath('data.variants.0.stock', 9);
});

it('refuses malformed products', function (array $fields, string $error) {
    apiAs(shopAdmin());
    postJson('/api/v1/shop/products', [...['name' => 'Shirt', 'variants' => [['price' => 1]]], ...$fields])->assertJsonValidationErrorFor($error);
})->with([
    'no variants' => [['variants' => []], 'variants'],
    'variants that are not a list of fields' => [['variants' => ['x']], 'variants.0'],
    'two variants without names' => [['variants' => [['price' => 1], ['price' => 2]]], 'variants.0.name'],
    'two variants with one name' => [['variants' => [['name' => 'M', 'price' => 1], ['name' => 'm', 'price' => 2]]], 'variants.0.name'],
    'a negative price' => [['variants' => [['price' => -1]]], 'variants.0.price'],
    'a negative stock' => [['variants' => [['price' => 1, 'stock' => -1]]], 'variants.0.stock'],
    'an unknown category' => [['category_id' => 99], 'category_id'],
    'an address with spaces' => [['slug' => 'Blue Shirt'], 'slug'],
    'a variant that does not exist' => [['variants' => [['id' => 99, 'price' => 1]]], 'variants.0.id'],
]);

it('does not move a variant from another product', function () {
    apiAs(shopAdmin());
    $shirt = makeProduct();
    $hat = makeProduct(['name' => 'Hat']);

    putJson("/api/v1/shop/products/{$shirt->id}", ['name' => 'Shirt', 'variants' => [['id' => $hat->variants[0]->id, 'price' => 1]]])->assertJsonValidationErrorFor('variants.0.id');
});

it('gives products with the same name different addresses', function () {
    expect([makeProduct()->slug, makeProduct()->slug, makeProduct(['name' => '!!!'])->slug])->toBe(['shirt', 'shirt-2', 'product']);
});

it('keeps images that are images, in order, and deletes their files', function () {
    apiAs(shopAdmin());
    $shirt = makeProduct();
    $url = "/api/v1/shop/products/{$shirt->id}/images";

    postJson($url, ['image' => UploadedFile::fake()->image('a.jpg')])->assertCreated();
    postJson($url, ['image' => UploadedFile::fake()->image('b.png')])->assertCreated()->assertJsonCount(2, 'data.images');
    postJson($url, ['image' => UploadedFile::fake()->create('shell.php', 1)])->assertJsonValidationErrorFor('image');
    postJson($url, ['image' => UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>')])->assertJsonValidationErrorFor('image');
    postJson($url, ['image' => UploadedFile::fake()->createWithContent('x.jpg', '<?php echo 1;')])->assertJsonValidationErrorFor('image');

    [$first, $second] = Image::query()->orderBy('id')->get()->all();
    putJson("{$url}/{$second->id}/first")->assertOk()->assertJsonPath('data.images.0.id', $second->id);
    $other = makeProduct(['name' => 'Hat']);
    deleteJson("/api/v1/shop/products/{$other->id}/images/{$first->id}")->assertNotFound();
    deleteJson("{$url}/{$first->id}")->assertNoContent();
    Storage::disk('public')->assertMissing($first->path)->assertExists($second->path);
    deleteJson("/api/v1/shop/products/{$shirt->id}")->assertNoContent();
    Storage::disk('public')->assertMissing($second->path);
});

it('keeps orders when their product is deleted', function () {
    $shirt = makeProduct();
    $order = placeOrder($shirt);
    apiAs(shopAdmin());

    deleteJson("/api/v1/shop/products/{$shirt->id}")->assertNoContent();
    getJson("/api/v1/shop/orders/{$order->id}")->assertOk()->assertJsonPath('data.lines.0.product_name', 'Shirt')->assertJsonPath('data.total', '25.00');
    putJson("/api/v1/shop/orders/{$order->id}/status", ['status' => 'cancelled'])->assertOk();
});

it('returns the goods once when an order is cancelled for good', function () {
    $shirt = makeProduct();
    $order = placeOrder($shirt, 3);
    apiAs(shopAdmin());
    $url = "/api/v1/shop/orders/{$order->id}/status";

    putJson($url, ['status' => 'shipped'])->assertOk();
    Notification::assertSentOnDemandTimes(OrderShipped::class, 1);
    expect($shirt->variants[0]->fresh()->stock)->toBe(2);
    putJson($url, ['status' => 'cancelled'])->assertOk();
    putJson($url, ['status' => 'cancelled'])->assertOk();
    expect($shirt->variants[0]->fresh()->stock)->toBe(5);
    Notification::assertSentOnDemandTimes(OrderCancelled::class, 1);
    putJson($url, ['status' => 'new'])->assertJsonValidationErrorFor('status');
});

it('records and withdraws a payment', function () {
    $order = placeOrder(makeProduct());
    apiAs(shopAdmin());

    expect(postJson("/api/v1/shop/orders/{$order->id}/payment")->assertOk()->json('data.paid_at'))->not->toBeNull();
    getJson('/api/v1/shop/orders?payment=paid')->assertJsonCount(1, 'data');
    deleteJson("/api/v1/shop/orders/{$order->id}/payment")->assertOk()->assertJsonPath('data.paid_at', null);
    getJson('/api/v1/shop/orders?payment=paid')->assertJsonCount(0, 'data');
});

it('finds orders by number, customer and status', function () {
    $shirt = makeProduct([], [['price' => 1]]);
    placeOrder($shirt);
    placeOrder($shirt);
    Order::query()->where('number', 2)->update(['customer_name' => 'Grace Hopper', 'status' => 'shipped']);
    apiAs(shopAdmin());

    foreach (['search=%232' => [2], 'search=grace' => [2], 'search=99999999999999' => [], 'status=new' => [1], 'sort=number&direction=asc' => [1, 2], '' => [2, 1]] as $query => $numbers) {
        expect(getJson("/api/v1/shop/orders?{$query}")->assertOk()->json('data.*.number'))->toBe($numbers);
    }
});

it('lets customers browse what is for sale', function () {
    $clothes = app(CategoryService::class)->save(new Category, 'Clothes');
    app(CategoryService::class)->save(new Category, 'Empty');
    makeProduct(['category_id' => $clothes->id], [['name' => 'M', 'price' => 30, 'stock' => 0], ['name' => 'L', 'price' => 40]]);
    makeProduct(['name' => 'Hat'], [['price' => 5]]);
    makeProduct(['name' => 'Secret', 'is_active' => false]);
    $names = fn (string $query) => getJson("/api/v1/shop/public/products?{$query}")->assertOk()->json('data.*.name');

    expect($names('sort=price'))->toBe(['Hat', 'Shirt'])
        ->and($names('sort=price&direction=desc'))->toBe(['Shirt', 'Hat'])
        ->and($names('sort=name'))->toBe(['Hat', 'Shirt'])
        ->and($names('category=clothes'))->toBe(['Shirt'])
        ->and($names('search=secret'))->toBe([]);
    getJson('/api/v1/shop/public/categories')->assertExactJson(['data' => [['name' => 'Clothes', 'slug' => 'clothes']]]);
    getJson('/api/v1/shop/public/products/shirt')->assertJsonPath('data.variants.0.in_stock', false)->assertJsonMissingPath('data.variants.0.stock');
});

it('manages categories and shipping methods', function () {
    apiAs(shopAdmin());
    $category = postJson('/api/v1/shop/categories', ['name' => 'Clothes'])->assertCreated()->assertJsonPath('data.slug', 'clothes')->json('data.id');
    $shirt = makeProduct(['category_id' => $category]);
    putJson("/api/v1/shop/categories/{$category}", ['name' => 'Wear'])->assertJsonPath('data.slug', 'clothes')->assertJsonPath('data.products_count', 1);
    getJson("/api/v1/shop/products?category={$category}")->assertJsonCount(1, 'data');
    deleteJson("/api/v1/shop/categories/{$category}")->assertNoContent();
    expect($shirt->fresh()->category_id)->toBeNull();

    $shipping = postJson('/api/v1/shop/shipping', ['name' => 'Pickup', 'price' => 0])->assertCreated()->json('data.id');
    putJson("/api/v1/shop/shipping/{$shipping}", ['name' => 'Pickup', 'price' => 0, 'is_active' => false])->assertJsonPath('data.is_active', false);
    getJson('/api/v1/shop/public/checkout-options')->assertJsonCount(0, 'data.shipping_methods');
    deleteJson("/api/v1/shop/shipping/{$shipping}")->assertNoContent();
    getJson('/api/v1/shop/products?stock=sold_out')->assertJsonCount(0, 'data');
    $shirt->variants[0]->update(['stock' => 0]);
    getJson('/api/v1/shop/products?stock=sold_out')->assertJsonCount(1, 'data');
});
