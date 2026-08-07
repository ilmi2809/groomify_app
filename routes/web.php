<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\GroomifyController;
use App\Http\Controllers\XenditController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->name('login.store');
    Route::get('/register', [AuthController::class, 'register'])->name('register');
    Route::post('/register', [AuthController::class, 'persist'])->name('register.store');
    Route::get('/forgot-password', [AuthController::class, 'forgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'resetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'updatePassword'])->name('password.update');
});

Route::controller(GroomifyController::class)->group(function (): void {
    Route::get('/', 'home')->name('home');
    Route::get('/booking/services', 'services')->name('booking.services');
    Route::post('/booking', 'saveBookingSelection')->name('booking.store');
    Route::get('/history', 'history')->name('history.index');
});

Route::post('/webhooks/xendit', [XenditController::class, 'webhook'])->name('xendit.webhook');
Route::get('/payments/xendit/return', [XenditController::class, 'return'])->name('xendit.return');

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

    Route::controller(GroomifyController::class)->group(function (): void {
        Route::get('/booking/payment', 'payment')->name('booking.payment');
        Route::get('/reservations/current', 'reservation')->name('reservations.current');
        Route::get('/reservations/{reservation}', 'showReservation')->name('reservations.show');
        Route::post('/reservations/{reservation}/cancel', 'cancelReservation')->name('reservations.cancel');
        Route::get('/reservations/{reservation}/review', 'createReview')->name('reservations.review.create');
        Route::post('/reservations/{reservation}/review', 'storeReview')->name('reservations.review.store');
    });
});
