<?php

use Illuminate\Support\Facades\Route;
use Ssdev\Headless\Features\Cms\CmsPermission;
use Ssdev\Headless\Features\Cms\Http\Controllers\MediaController;
use Ssdev\Headless\Features\Cms\Http\Controllers\PageController;
use Ssdev\Headless\Features\Cms\Http\Controllers\PostController;
use Ssdev\Headless\Http\Middleware\RequireVerifiedEmail;

// Every permission below comes on top of cms.view.
Route::middleware(['auth', RequireVerifiedEmail::class, 'can:'.CmsPermission::View->value])->prefix('cms')->whereNumber(['entry', 'revision', 'media'])->group(function () {
    $canEdit = 'can:'.CmsPermission::Edit->value;
    $canPublish = 'can:'.CmsPermission::Publish->value;
    $canDelete = 'can:'.CmsPermission::Delete->value;

    foreach (['pages' => PageController::class, 'posts' => PostController::class] as $section => $controller) {
        Route::get($section, [$controller, 'index'])->name("headless.cms.{$section}.index");
        Route::get("{$section}/create", [$controller, 'create'])->middleware($canEdit)->name("headless.cms.{$section}.create");
        Route::post($section, [$controller, 'store'])->middleware($canEdit)->name("headless.cms.{$section}.store");
        Route::get("{$section}/{entry}", [$controller, 'edit'])->name("headless.cms.{$section}.edit");
        Route::put("{$section}/{entry}", [$controller, 'update'])->middleware($canEdit)->name("headless.cms.{$section}.update");
        Route::delete("{$section}/{entry}", [$controller, 'destroy'])->middleware($canDelete)->name("headless.cms.{$section}.destroy");
        Route::put("{$section}/{entry}/publication", [$controller, 'publish'])->middleware($canPublish)->name("headless.cms.{$section}.publication.update");
        Route::delete("{$section}/{entry}/publication", [$controller, 'unpublish'])->middleware($canPublish)->name("headless.cms.{$section}.publication.destroy");
        Route::post("{$section}/{entry}/revisions/{revision}/restore", [$controller, 'restore'])->middleware($canEdit)->name("headless.cms.{$section}.revisions.restore");
    }

    Route::get('media', [MediaController::class, 'index'])->name('headless.cms.media.index');
    Route::get('media/options', [MediaController::class, 'options'])->name('headless.cms.media.options');
    Route::post('media', [MediaController::class, 'store'])->middleware($canEdit)->name('headless.cms.media.store');
    Route::put('media/{media}', [MediaController::class, 'update'])->middleware($canEdit)->name('headless.cms.media.update');
    Route::delete('media/{media}', [MediaController::class, 'destroy'])->middleware($canDelete)->name('headless.cms.media.destroy');
});
