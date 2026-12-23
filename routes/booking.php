<?php

use Illuminate\Support\Facades\Route;
use Ssdev\Headless\Features\Booking\BookingPermission;
use Ssdev\Headless\Features\Booking\Http\Controllers\AppointmentController;
use Ssdev\Headless\Features\Booking\Http\Controllers\AvailabilityController;
use Ssdev\Headless\Features\Booking\Http\Controllers\ProviderController;
use Ssdev\Headless\Features\Booking\Http\Controllers\ScheduleController;
use Ssdev\Headless\Features\Booking\Http\Controllers\ServiceController;
use Ssdev\Headless\Features\Booking\Http\Controllers\TimeOffController;
use Ssdev\Headless\Http\Middleware\RequireVerifiedEmail;

// Every permission below comes on top of booking.view.
Route::middleware(['auth', RequireVerifiedEmail::class, 'can:'.BookingPermission::View->value])->prefix('booking')->whereNumber(['appointment', 'service', 'provider', 'timeOff'])->group(function () {
    $canEdit = 'can:'.BookingPermission::Edit->value;

    Route::get('schedule', ScheduleController::class)->name('headless.booking.schedule');
    Route::get('availability', AvailabilityController::class)->name('headless.booking.availability');

    Route::get('appointments', [AppointmentController::class, 'index'])->name('headless.booking.appointments.index');
    Route::get('appointments/create', [AppointmentController::class, 'create'])->middleware($canEdit)->name('headless.booking.appointments.create');
    Route::post('appointments', [AppointmentController::class, 'store'])->middleware($canEdit)->name('headless.booking.appointments.store');
    Route::get('appointments/{appointment}', [AppointmentController::class, 'show'])->name('headless.booking.appointments.show');
    Route::put('appointments/{appointment}', [AppointmentController::class, 'update'])->middleware($canEdit)->name('headless.booking.appointments.update');
    Route::put('appointments/{appointment}/status', [AppointmentController::class, 'changeStatus'])->middleware($canEdit)->name('headless.booking.appointments.status.update');
    Route::delete('appointments/{appointment}', [AppointmentController::class, 'destroy'])->middleware('can:'.BookingPermission::Delete->value)->name('headless.booking.appointments.destroy');

    Route::middleware('can:'.BookingPermission::Settings->value)->group(function () {
        Route::get('services', [ServiceController::class, 'index'])->name('headless.booking.services.index');
        Route::get('services/create', [ServiceController::class, 'create'])->name('headless.booking.services.create');
        Route::post('services', [ServiceController::class, 'store'])->name('headless.booking.services.store');
        Route::get('services/{service}', [ServiceController::class, 'edit'])->name('headless.booking.services.edit');
        Route::put('services/{service}', [ServiceController::class, 'update'])->name('headless.booking.services.update');
        Route::delete('services/{service}', [ServiceController::class, 'destroy'])->name('headless.booking.services.destroy');

        Route::get('providers', [ProviderController::class, 'index'])->name('headless.booking.providers.index');
        Route::get('providers/create', [ProviderController::class, 'create'])->name('headless.booking.providers.create');
        Route::post('providers', [ProviderController::class, 'store'])->name('headless.booking.providers.store');
        Route::get('providers/{provider}', [ProviderController::class, 'edit'])->name('headless.booking.providers.edit');
        Route::put('providers/{provider}', [ProviderController::class, 'update'])->name('headless.booking.providers.update');
        Route::delete('providers/{provider}', [ProviderController::class, 'destroy'])->name('headless.booking.providers.destroy');

        Route::get('time-off', [TimeOffController::class, 'index'])->name('headless.booking.time-off.index');
        Route::post('time-off', [TimeOffController::class, 'store'])->name('headless.booking.time-off.store');
        Route::delete('time-off/{timeOff}', [TimeOffController::class, 'destroy'])->name('headless.booking.time-off.destroy');
    });
});
