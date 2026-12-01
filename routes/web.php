<?php

use App\Http\Controllers\Web\BookingController;
use App\Http\Controllers\Web\BookingWizardController;
use App\Http\Controllers\Web\ScheduleController;
use Illuminate\Support\Facades\Route;

// Halaman web (dapat dicetak lewat fungsi cetak browser).
Route::get('/', [ScheduleController::class, 'index'])->name('jadwal');
Route::get('/booking', [BookingWizardController::class, 'index'])->name('booking.wizard');

Route::middleware('auth')->group(function () {
    Route::get('/booking/{booking}/bukti', [BookingController::class, 'show'])->name('bookings.show');
    Route::get('/booking/{booking}/pdf', [BookingController::class, 'pdf'])->name('bookings.pdf');
});
