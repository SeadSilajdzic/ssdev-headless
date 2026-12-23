<?php

use Illuminate\Support\Facades\Route;
use Ssdev\Headless\Features\Shop\Http\Controllers\Api\CategoryController;
use Ssdev\Headless\Features\Shop\Http\Controllers\Api\OrderController;
use Ssdev\Headless\Features\Shop\Http\Controllers\Api\ProductController;
use Ssdev\Headless\Features\Shop\Http\Controllers\Api\ShippingMethodController;
use Ssdev\Headless\Features\Shop\ShopPermission;

// Every permission below comes on top of shop.view.
Route::middleware(['auth:sanctum', 'can:'.ShopPermission::View->value])->prefix('shop')->whereNumber(['order', 'product', 'image', 'category', 'method'])->group(function () {
    Route::get('products', [ProductController::class, 'index'])->name('headless.api.shop.products.index');
    Route::get('products/{product}', [ProductController::class, 'show'])->name('headless.api.shop.products.show');
    Route::get('categories', [CategoryController::class, 'index'])->name('headless.api.shop.categories.index');
    Route::get('shipping', [ShippingMethodController::class, 'index'])->name('headless.api.shop.shipping.index');

    Route::middleware('can:'.ShopPermission::Orders->value)->group(function () {
        Route::get('orders', [OrderController::class, 'index'])->name('headless.api.shop.orders.index');
        Route::get('orders/{order}', [OrderController::class, 'show'])->name('headless.api.shop.orders.show');
        Route::put('orders/{order}/status', [OrderController::class, 'changeStatus'])->name('headless.api.shop.orders.status.update');
        Route::post('orders/{order}/payment', [OrderController::class, 'markPaid'])->name('headless.api.shop.orders.payment.store');
        Route::delete('orders/{order}/payment', [OrderController::class, 'markUnpaid'])->name('headless.api.shop.orders.payment.destroy');
    });

    Route::middleware('can:'.ShopPermission::Edit->value)->group(function () {
        Route::post('products', [ProductController::class, 'store'])->name('headless.api.shop.products.store');
        Route::put('products/{product}', [ProductController::class, 'update'])->name('headless.api.shop.products.update');
        Route::delete('products/{product}', [ProductController::class, 'destroy'])->name('headless.api.shop.products.destroy');
        Route::post('products/{product}/images', [ProductController::class, 'addImage'])->name('headless.api.shop.products.images.store');
        Route::put('products/{product}/images/{image}/first', [ProductController::class, 'makeImageFirst'])->name('headless.api.shop.products.images.first');
        Route::delete('products/{product}/images/{image}', [ProductController::class, 'removeImage'])->name('headless.api.shop.products.images.destroy');

        Route::post('categories', [CategoryController::class, 'store'])->name('headless.api.shop.categories.store');
        Route::put('categories/{category}', [CategoryController::class, 'update'])->name('headless.api.shop.categories.update');
        Route::delete('categories/{category}', [CategoryController::class, 'destroy'])->name('headless.api.shop.categories.destroy');
    });

    Route::middleware('can:'.ShopPermission::Settings->value)->group(function () {
        Route::post('shipping', [ShippingMethodController::class, 'store'])->name('headless.api.shop.shipping.store');
        Route::put('shipping/{method}', [ShippingMethodController::class, 'update'])->name('headless.api.shop.shipping.update');
        Route::delete('shipping/{method}', [ShippingMethodController::class, 'destroy'])->name('headless.api.shop.shipping.destroy');
    });
});
