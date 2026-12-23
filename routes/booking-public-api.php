<?php

use Illuminate\Support\Facades\Route;
use Ssdev\Headless\Features\Booking\AppointmentService;
use Ssdev\Headless\Features\Booking\BookingServiceProvider;
use Ssdev\Headless\Features\Booking\Http\Controllers\Api\PublicBookingController;
use Ssdev\Headless\Features\Booking\Http\Controllers\AvailabilityController;

Route::prefix('booking/public')->where(['reference' => '[A-Za-z0-9]{'.AppointmentService::REFERENCE_LENGTH.'}'])->group(function () {
    Route::get('services', [PublicBookingController::class, 'services'])->name('headless.api.booking.public.services');
    Route::get('availability', AvailabilityController::class)->name('headless.api.booking.public.availability');
    Route::post('appointments', [PublicBookingController::class, 'store'])->middleware('throttle:'.BookingServiceProvider::RATE_LIMIT)->name('headless.api.booking.public.appointments.store');
    Route::get('appointments/{reference}', [PublicBookingController::class, 'show'])->name('headless.api.booking.public.appointments.show');
    Route::delete('appointments/{reference}', [PublicBookingController::class, 'destroy'])->name('headless.api.booking.public.appointments.destroy');
});
