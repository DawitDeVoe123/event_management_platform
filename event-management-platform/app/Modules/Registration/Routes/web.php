<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Registration\Http\Controllers\AuthController;
use App\Modules\Registration\Http\Controllers\ProfileController;
use App\Modules\Registration\Http\Controllers\AttendeeDashboardController;
use App\Modules\Registration\Http\Controllers\CreatorDashboardController;
use App\Modules\Registration\Http\Controllers\VerificationController;

/*
|--------------------------------------------------------------------------
| Registration Module Web Routes
|--------------------------------------------------------------------------
| All routes are prefixed with appropriate middleware groups
| and use the 'registration' view namespace
*/

// Public Routes (No Authentication Required)
Route::middleware('guest')->group(function () {

    // Welcome Page
    Route::get('/', [AuthController::class, 'showWelcome'])
        ->name('home');

    // Login Routes
    Route::prefix('login')->name('login.')->group(function () {
        Route::get('/', [AuthController::class, 'showLoginForm'])
            ->name('form');
        Route::post('/', [AuthController::class, 'login'])
            ->name('submit')
            ->middleware('throttle:5,1'); // 5 attempts per minute
    });

    // Registration Routes
    Route::prefix('register')->name('register.')->group(function () {
        Route::get('/', [AuthController::class, 'showRegisterForm'])
            ->name('form');
        Route::post('/', [AuthController::class, 'register'])
            ->name('submit')
            ->middleware('throttle:3,1'); // 3 attempts per minute
    });

    // Password Reset Routes
    Route::prefix('password')->name('password.')->group(function () {
        Route::get('/forgot', [AuthController::class, 'showForgotPassword'])
            ->name('request');
        Route::post('/forgot', [AuthController::class, 'sendResetLink'])
            ->name('email')
            ->middleware('throttle:3,1');

        Route::get('/reset/{token}', [AuthController::class, 'showResetForm'])
            ->name('reset');
        Route::post('/reset', [AuthController::class, 'resetPassword'])
            ->name('update')
            ->middleware('throttle:3,1');
    });
});

// Protected Routes (Authentication Required)
Route::middleware(['auth'])->group(function () {

    // Single Logout Route
    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('logout');

    // Profile Routes
    Route::prefix('profile')->name('profile.')->group(function () {
        Route::get('/', [ProfileController::class, 'show'])
            ->name('show');
        Route::get('/edit', [ProfileController::class, 'edit'])
            ->name('edit');
        Route::put('/', [ProfileController::class, 'update'])
            ->name('update');
        Route::put('/password', [ProfileController::class, 'changePassword'])
            ->name('password');
        Route::post('/avatar', [ProfileController::class, 'uploadAvatar'])
            ->name('avatar');
        Route::delete('/', [ProfileController::class, 'destroy'])
            ->name('destroy')
            ->middleware('password.confirm');
    });

    // Email Verification Routes
    Route::prefix('email')->name('verification.')->group(function () {
        Route::get('/verify', [VerificationController::class, 'showNotice'])
            ->name('notice');
        Route::get('/verify/{id}/{hash}', [VerificationController::class, 'verify'])
            ->name('verify')
            ->middleware(['signed', 'throttle:6,1']);
        Route::post('/resend', [VerificationController::class, 'resend'])
            ->name('resend')
            ->middleware('throttle:2,1');
    });

    // Attendee Dashboard Routes
    Route::prefix('dashboard')->name('attendee.')->group(function () {
        Route::get('/', [AttendeeDashboardController::class, 'index'])
            ->name('dashboard');
        Route::get('/bookings', [AttendeeDashboardController::class, 'bookings'])
            ->name('bookings');
        Route::get('/wallet', [AttendeeDashboardController::class, 'wallet'])
            ->name('wallet');
    });

    // Creator Routes (with approval check)
    Route::prefix('creator')->name('creator.')->middleware(['creator.approved'])->group(function () {
        Route::get('/dashboard', [CreatorDashboardController::class, 'index'])
            ->name('dashboard');
        Route::get('/analytics', [CreatorDashboardController::class, 'analytics'])
            ->name('analytics');
        Route::get('/events/{event}/bookings', [CreatorDashboardController::class, 'eventBookings'])
            ->name('event.bookings');
    });
});

// ========== PUBLIC ROUTES (NO AUTH REQUIRED) ==========
// Pending Creator Route (no approval needed) - MOVED OUTSIDE AUTH GROUP
Route::get('/creator/pending', [CreatorDashboardController::class, 'pending'])
    ->name('creator.pending');

// Generic Admin Dashboard Route used by shared admin layouts and redirects
Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin|super-admin|superadmin'])->group(function () {
    Route::get('/dashboard', function () {
        if (\Illuminate\Support\Facades\Route::has('admin.events.index')) {
            return redirect()->route('admin.events.index');
        }

        return redirect()->route('admin.attendee.dashboard');
    })->name('dashboard');
});

Route::get('/test-redirect', function() {
    return redirect()->route('creator.pending')
        ->with('success', '✅ This is a test success message from the redirect!');
});
