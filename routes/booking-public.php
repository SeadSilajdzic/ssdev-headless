<?php

use Illuminate\Support\Facades\Route;
use Ssdev\Headless\Features\Booking\AppointmentService;
use Ssdev\Headless\Features\Booking\BookingServiceProvider;
use Ssdev\Headless\Features\Booking\Http\Controllers\AvailabilityController;
use Ssdev\Headless\Features\Booking\Http\Controllers\PublicBookingController;
use Ssdev\Headless\Http\Middleware\RejectHoneypotSubmissions;

Route::prefix(config('headless.booking.path'))->where(['reference' => '[A-Za-z0-9]{'.AppointmentService::REFERENCE_LENGTH.'}'])->group(function () {
    Route::get('/', [PublicBookingController::class, 'create'])->name('headless.booking.public.create');
    Route::get('availability', AvailabilityController::class)->middleware('throttle:60,1')->name('headless.booking.public.availability');
    Route::post('/', [PublicBookingController::class, 'store'])
        ->middleware(['throttle:'.BookingServiceProvider::RATE_LIMIT, RejectHoneypotSubmissions::class])
        ->name('headless.booking.public.store');
    Route::get('{reference}', [PublicBookingController::class, 'show'])->name('headless.booking.public.show');
    Route::delete('{reference}', [PublicBookingController::class, 'destroy'])->name('headless.booking.public.destroy');
});
