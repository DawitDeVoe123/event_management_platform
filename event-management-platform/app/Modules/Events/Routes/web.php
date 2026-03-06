<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Events\Http\Controllers\EventController;
use App\Modules\Events\Http\Controllers\CategoryController;
use App\Modules\Events\Http\Controllers\BookingController; // Add this

Route::group(['prefix' => 'events', 'as' => 'events.'], function () {
    // Public routes
    Route::get('/', [EventController::class, 'index'])->name('index');
    Route::get('/calendar', [EventController::class, 'calendar'])->name('calendar');

    // Categories (static routes must come before the dynamic slug route)
    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::get('/categories/{category:slug}', [CategoryController::class, 'show'])->name('categories.show');

    // Dynamic event slug removed here so authenticated routes (like /create) are matched first.
});

// Authenticated routes
Route::group(['prefix' => 'events', 'as' => 'events.', 'middleware' => ['auth']], function () {
    Route::get('/create', [EventController::class, 'create'])->name('create');
    Route::post('/', [EventController::class, 'store'])->name('store');
    
    // Booking routes - ADD THESE
    Route::get('/my-bookings', [BookingController::class, 'myBookings'])->name('my-bookings');
    
    Route::group(['prefix' => '{event}'], function () {
        Route::get('/edit', [EventController::class, 'edit'])->name('edit');
        Route::put('/', [EventController::class, 'update'])->name('update');
        Route::delete('/', [EventController::class, 'destroy'])->name('destroy');
        
        // Event actions
        Route::post('/publish', [EventController::class, 'publish'])->name('publish');
        Route::post('/cancel', [EventController::class, 'cancel'])->name('cancel');
        Route::post('/duplicate', [EventController::class, 'duplicate'])->name('duplicate');
        
        // Booking routes for specific event - ADD THESE
        Route::get('/book', [BookingController::class, 'create'])->name('book');
        Route::post('/book', [BookingController::class, 'store'])->name('book.store');
    });
});

// Booking confirmation route (outside event prefix)
Route::group(['prefix' => 'bookings', 'as' => 'events.', 'middleware' => ['auth']], function () {
    Route::get('/{booking}/confirmation', [BookingController::class, 'confirmation'])->name('booking.confirmation');
    Route::post('/{booking}/cancel', [BookingController::class, 'cancel'])->name('booking.cancel');
});

// Dynamic event slug registered after authenticated routes so it doesn't capture reserved paths
Route::get('events/{event:slug}', [EventController::class, 'show'])->name('events.show');

