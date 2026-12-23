<?php

use Illuminate\Support\Facades\Route;
use Ssdev\Headless\Features\Booking\BookingPermission;
use Ssdev\Headless\Features\Booking\Http\Controllers\Api\AppointmentController;
use Ssdev\Headless\Features\Booking\Http\Controllers\Api\ProviderController;
use Ssdev\Headless\Features\Booking\Http\Controllers\Api\ServiceController;
use Ssdev\Headless\Features\Booking\Http\Controllers\Api\TimeOffController;
use Ssdev\Headless\Features\Booking\Http\Controllers\AvailabilityController;

// Every permission below comes on top of booking.view.
Route::middleware(['auth:sanctum', 'can:'.BookingPermission::View->value])->prefix('booking')->whereNumber(['appointment', 'service', 'provider', 'timeOff'])->group(function () {
    $canEdit = 'can:'.BookingPermission::Edit->value;

    Route::get('availability', AvailabilityController::class)->name('headless.api.booking.availability');

    Route::get('appointments', [AppointmentController::class, 'index'])->name('headless.api.booking.appointments.index');
    Route::post('appointments', [AppointmentController::class, 'store'])->middleware($canEdit)->name('headless.api.booking.appointments.store');
    Route::get('appointments/{appointment}', [AppointmentController::class, 'show'])->name('headless.api.booking.appointments.show');
    Route::put('appointments/{appointment}', [AppointmentController::class, 'update'])->middleware($canEdit)->name('headless.api.booking.appointments.update');
    Route::put('appointments/{appointment}/status', [AppointmentController::class, 'changeStatus'])->middleware($canEdit)->name('headless.api.booking.appointments.status.update');
    Route::delete('appointments/{appointment}', [AppointmentController::class, 'destroy'])->middleware('can:'.BookingPermission::Delete->value)->name('headless.api.booking.appointments.destroy');

    Route::get('services', [ServiceController::class, 'index'])->name('headless.api.booking.services.index');
    Route::get('services/{service}', [ServiceController::class, 'show'])->name('headless.api.booking.services.show');
    Route::get('providers', [ProviderController::class, 'index'])->name('headless.api.booking.providers.index');
    Route::get('providers/{provider}', [ProviderController::class, 'show'])->name('headless.api.booking.providers.show');
    Route::get('time-off', [TimeOffController::class, 'index'])->name('headless.api.booking.time-off.index');

    Route::middleware('can:'.BookingPermission::Settings->value)->group(function () {
        Route::post('services', [ServiceController::class, 'store'])->name('headless.api.booking.services.store');
        Route::put('services/{service}', [ServiceController::class, 'update'])->name('headless.api.booking.services.update');
        Route::delete('services/{service}', [ServiceController::class, 'destroy'])->name('headless.api.booking.services.destroy');
        Route::post('providers', [ProviderController::class, 'store'])->name('headless.api.booking.providers.store');
        Route::put('providers/{provider}', [ProviderController::class, 'update'])->name('headless.api.booking.providers.update');
        Route::delete('providers/{provider}', [ProviderController::class, 'destroy'])->name('headless.api.booking.providers.destroy');
        Route::post('time-off', [TimeOffController::class, 'store'])->name('headless.api.booking.time-off.store');
        Route::delete('time-off/{timeOff}', [TimeOffController::class, 'destroy'])->name('headless.api.booking.time-off.destroy');
    });
});
