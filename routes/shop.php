<?php

use Illuminate\Support\Facades\Route;
use Ssdev\Headless\Features\Shop\Http\Controllers\CategoryController;
use Ssdev\Headless\Features\Shop\Http\Controllers\OrderController;
use Ssdev\Headless\Features\Shop\Http\Controllers\ProductController;
use Ssdev\Headless\Features\Shop\Http\Controllers\ProductImageController;
use Ssdev\Headless\Features\Shop\Http\Controllers\ShippingMethodController;
use Ssdev\Headless\Features\Shop\ShopPermission;
use Ssdev\Headless\Http\Middleware\RequireVerifiedEmail;

// Every permission below comes on top of shop.view.
Route::middleware(['auth', RequireVerifiedEmail::class, 'can:'.ShopPermission::View->value])->prefix('shop-admin')->whereNumber(['order', 'product', 'image', 'category', 'method'])->group(function () {
    Route::get('products', [ProductController::class, 'index'])->name('headless.shop.products.index');
    Route::get('products/{product}', [ProductController::class, 'edit'])->name('headless.shop.products.edit');

    Route::middleware('can:'.ShopPermission::Orders->value)->group(function () {
        Route::get('orders', [OrderController::class, 'index'])->name('headless.shop.orders.index');
        Route::get('orders/{order}', [OrderController::class, 'show'])->name('headless.shop.orders.show');
        Route::put('orders/{order}/status', [OrderController::class, 'changeStatus'])->name('headless.shop.orders.status.update');
        Route::post('orders/{order}/payment', [OrderController::class, 'markPaid'])->name('headless.shop.orders.payment.store');
        Route::delete('orders/{order}/payment', [OrderController::class, 'markUnpaid'])->name('headless.shop.orders.payment.destroy');
    });

    Route::middleware('can:'.ShopPermission::Edit->value)->group(function () {
        Route::get('products/create', [ProductController::class, 'create'])->name('headless.shop.products.create');
        Route::post('products', [ProductController::class, 'store'])->name('headless.shop.products.store');
        Route::put('products/{product}', [ProductController::class, 'update'])->name('headless.shop.products.update');
        Route::delete('products/{product}', [ProductController::class, 'destroy'])->name('headless.shop.products.destroy');
        Route::post('products/{product}/images', [ProductImageController::class, 'store'])->name('headless.shop.products.images.store');
        Route::put('products/{product}/images/{image}/first', [ProductImageController::class, 'makeFirst'])->name('headless.shop.products.images.first');
        Route::delete('products/{product}/images/{image}', [ProductImageController::class, 'destroy'])->name('headless.shop.products.images.destroy');

        Route::get('categories', [CategoryController::class, 'index'])->name('headless.shop.categories.index');
        Route::post('categories', [CategoryController::class, 'store'])->name('headless.shop.categories.store');
        Route::put('categories/{category}', [CategoryController::class, 'update'])->name('headless.shop.categories.update');
        Route::delete('categories/{category}', [CategoryController::class, 'destroy'])->name('headless.shop.categories.destroy');
    });

    Route::middleware('can:'.ShopPermission::Settings->value)->group(function () {
        Route::get('shipping', [ShippingMethodController::class, 'index'])->name('headless.shop.shipping.index');
        Route::post('shipping', [ShippingMethodController::class, 'store'])->name('headless.shop.shipping.store');
        Route::put('shipping/{method}', [ShippingMethodController::class, 'update'])->name('headless.shop.shipping.update');
        Route::delete('shipping/{method}', [ShippingMethodController::class, 'destroy'])->name('headless.shop.shipping.destroy');
    });
});
