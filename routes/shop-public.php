<?php

use Illuminate\Support\Facades\Route;
use Ssdev\Headless\Features\Shop\CheckoutService;
use Ssdev\Headless\Features\Shop\Http\Controllers\CartController;
use Ssdev\Headless\Features\Shop\Http\Controllers\CatalogController;
use Ssdev\Headless\Features\Shop\Http\Controllers\CheckoutController;
use Ssdev\Headless\Features\Shop\ShopServiceProvider;
use Ssdev\Headless\Http\Middleware\RejectHoneypotSubmissions;

Route::prefix(config('headless.shop.path'))->where(['reference' => '[A-Za-z0-9]{'.CheckoutService::REFERENCE_LENGTH.'}'])->group(function () {
    Route::get('/', [CatalogController::class, 'index'])->name('headless.shop.public.index');
    Route::get('products/{slug}', [CatalogController::class, 'show'])->name('headless.shop.public.products.show');

    Route::get('cart', [CartController::class, 'show'])->name('headless.shop.public.cart.show');
    Route::post('cart', [CartController::class, 'store'])->name('headless.shop.public.cart.store');
    Route::put('cart', [CartController::class, 'update'])->name('headless.shop.public.cart.update');

    Route::get('checkout', [CheckoutController::class, 'show'])->name('headless.shop.public.checkout.show');
    Route::post('checkout', [CheckoutController::class, 'store'])
        ->middleware(['throttle:'.ShopServiceProvider::RATE_LIMIT, RejectHoneypotSubmissions::class])
        ->name('headless.shop.public.checkout.store');
    Route::get('orders/{reference}', [CheckoutController::class, 'order'])->name('headless.shop.public.orders.show');
    Route::post('orders/{reference}/pay', [CheckoutController::class, 'pay'])->middleware('throttle:10,1')->name('headless.shop.public.orders.pay');
});
