<?php

use Illuminate\Support\Facades\Route;
use Ssdev\Headless\Features\Cms\Http\Controllers\Api\SiteController;

Route::prefix('cms/public')->group(function () {
    Route::get('menu', [SiteController::class, 'menu'])->name('headless.api.cms.public.menu');
    Route::get('pages/{slug}', [SiteController::class, 'page'])->name('headless.api.cms.public.pages.show');
    Route::get('posts', [SiteController::class, 'posts'])->name('headless.api.cms.public.posts.index');
    Route::get('posts/{slug}', [SiteController::class, 'post'])->name('headless.api.cms.public.posts.show');
});
