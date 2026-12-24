<?php

use Illuminate\Support\Facades\Route;
use Ssdev\Headless\Http\Controllers\SetupController;
use Ssdev\Headless\Http\Middleware\EnsureSetupIsAllowed;
use Ssdev\Headless\Setup\SetupAccess;

// Without the web group: a project that has not run its migrations yet may have no sessions table.
Route::middleware(EnsureSetupIsAllowed::class)->prefix(SetupAccess::PATH)->group(function () {
    Route::get('/', [SetupController::class, 'show'])->name('headless.setup');
    Route::post('/', [SetupController::class, 'store'])->name('headless.setup.store');
    Route::get('progress', [SetupController::class, 'progress'])->name('headless.setup.progress');
});
