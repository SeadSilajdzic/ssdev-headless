<?php

use Illuminate\Support\Facades\Route;
use Ssdev\Headless\Features\Cms\Http\Controllers\SiteController;

Route::get(config('headless.cms.blog_path'), [SiteController::class, 'blog'])->name('headless.cms.public.blog');
Route::get(config('headless.cms.blog_path').'/{slug}', [SiteController::class, 'post'])->name('headless.cms.public.posts.show');
Route::get(config('headless.cms.pages_path').'/{slug}', [SiteController::class, 'page'])->name('headless.cms.public.pages.show');
