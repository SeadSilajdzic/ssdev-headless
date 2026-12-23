<?php

use Illuminate\Support\Facades\Route;
use Ssdev\Headless\Features\Shop\CheckoutService;
use Ssdev\Headless\Features\Shop\Http\Controllers\Api\PublicShopController;
use Ssdev\Headless\Features\Shop\ShopServiceProvider;

Route::prefix('shop/public')->where(['reference' => '[A-Za-z0-9]{'.CheckoutService::REFERENCE_LENGTH.'}'])->group(function () {
    Route::get('products', [PublicShopController::class, 'products'])->name('headless.api.shop.public.products.index');
    Route::get('products/{slug}', [PublicShopController::class, 'product'])->name('headless.api.shop.public.products.show');
    Route::get('categories', [PublicShopController::class, 'categories'])->name('headless.api.shop.public.categories');
    Route::get('checkout-options', [PublicShopController::class, 'checkoutOptions'])->name('headless.api.shop.public.checkout-options');
    Route::post('cart', [PublicShopController::class, 'priceCart'])->name('headless.api.shop.public.cart');
    Route::post('orders', [PublicShopController::class, 'placeOrder'])->middleware('throttle:'.ShopServiceProvider::RATE_LIMIT)->name('headless.api.shop.public.orders.store');
    Route::get('orders/{reference}', [PublicShopController::class, 'order'])->name('headless.api.shop.public.orders.show');
    Route::post('orders/{reference}/pay', [PublicShopController::class, 'pay'])->middleware('throttle:10,1')->name('headless.api.shop.public.orders.pay');
});
