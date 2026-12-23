<?php

use Illuminate\Support\Facades\Route;
use Ssdev\Headless\Features\Cms\CmsPermission;
use Ssdev\Headless\Features\Cms\Http\Controllers\Api\MediaController;
use Ssdev\Headless\Features\Cms\Http\Controllers\Api\PageController;
use Ssdev\Headless\Features\Cms\Http\Controllers\Api\PostController;

// Every permission below comes on top of cms.view.
Route::middleware(['auth:sanctum', 'can:'.CmsPermission::View->value])->prefix('cms')->whereNumber(['entry', 'revision', 'media'])->group(function () {
    $canEdit = 'can:'.CmsPermission::Edit->value;
    $canPublish = 'can:'.CmsPermission::Publish->value;
    $canDelete = 'can:'.CmsPermission::Delete->value;

    foreach (['pages' => PageController::class, 'posts' => PostController::class] as $section => $controller) {
        Route::get($section, [$controller, 'index'])->name("headless.api.cms.{$section}.index");
        Route::post($section, [$controller, 'store'])->middleware($canEdit)->name("headless.api.cms.{$section}.store");
        Route::get("{$section}/{entry}", [$controller, 'show'])->name("headless.api.cms.{$section}.show");
        Route::put("{$section}/{entry}", [$controller, 'update'])->middleware($canEdit)->name("headless.api.cms.{$section}.update");
        Route::delete("{$section}/{entry}", [$controller, 'destroy'])->middleware($canDelete)->name("headless.api.cms.{$section}.destroy");
        Route::put("{$section}/{entry}/publication", [$controller, 'publish'])->middleware($canPublish)->name("headless.api.cms.{$section}.publication.update");
        Route::delete("{$section}/{entry}/publication", [$controller, 'unpublish'])->middleware($canPublish)->name("headless.api.cms.{$section}.publication.destroy");
        Route::get("{$section}/{entry}/revisions", [$controller, 'revisions'])->name("headless.api.cms.{$section}.revisions.index");
        Route::post("{$section}/{entry}/revisions/{revision}/restore", [$controller, 'restore'])->middleware($canEdit)->name("headless.api.cms.{$section}.revisions.restore");
    }

    Route::get('media', [MediaController::class, 'index'])->name('headless.api.cms.media.index');
    Route::post('media', [MediaController::class, 'store'])->middleware($canEdit)->name('headless.api.cms.media.store');
    Route::put('media/{media}', [MediaController::class, 'update'])->middleware($canEdit)->name('headless.api.cms.media.update');
    Route::delete('media/{media}', [MediaController::class, 'destroy'])->middleware($canDelete)->name('headless.api.cms.media.destroy');
});
