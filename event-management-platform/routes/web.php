<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Events\Http\Controllers\EventController;

/*
|--------------------------------------------------------------------------
| Events Module Web Routes
|--------------------------------------------------------------------------
*/

// Home page - shows events listing
Route::get('/', [EventController::class, 'index'])->name('home');

// Static pages
Route::view('/about', 'about')->name('about');
Route::view('/contact', 'contact')->name('contact');
Route::view('/privacy-policy', 'privacy')->name('privacy');
Route::view('/terms-of-service', 'terms')->name('terms');
Route::view('/cookie-policy', 'cookies')->name('cookies');

// =============================================
// AUTHENTICATION ALIAS 
// =============================================
Route::get('/login', function() {
    return view('registration::login');  // Direct to the login view
})->name('login');

// =============================================
// SIGN UP / REGISTRATION ROUTES 
// =============================================

// When user clicks "Sign Up" in Events module, go to Registration module's register page
Route::get('/sign-up', function () {
    // Direct redirect to the registration module's register page
    return redirect('/register');
})->name('events.sign-up');

// Alternative: Using named route (more robust)
Route::get('/register-now', function () {
    // Check if the named route exists
    if (Route::has('register.form')) {
        return redirect()->route('register.form');
    }
    // Fallback to URL
    return redirect('/register');
})->name('events.register-now');

// Join event redirect
Route::get('/join-event', function () {
    session()->flash('message', 'Please create an account to join this event');
    return redirect('/register');
})->name('events.join');

// Multiple sign up entry points
Route::get('/signup', function () {
    return redirect('/register');
})->name('events.signup');

Route::get('/create-account', function () {
    return redirect('/register');
})->name('events.create-account');

// Test route
Route::get('/test-routing', function () {
    return 'Routing is working! Current time: ' . now();
});
Route::get('/test-pending', function() {
    return redirect()->route('creator.pending')
        ->with('success', '✅ This is a test success message! Your registration was successful.');
});
Route::get('/test-creator-registration', function() {
    try {
        // Create a test creator directly
        $user = App\Modules\Registration\Models\User::create([
            'first_name' => 'Test',
            'last_name' => 'Creator',
            'email' => 'test.creator.' . time() . '@example.com',
            'password' => Hash::make('Password123!'),
            'user_type' => 'event_creator',
            'username' => 'test.creator.' . time(),
            'is_approved' => false,
            'is_active' => true
        ]);
        
        return "✅ Test creator created successfully! ID: " . $user->id;
    } catch (\Exception $e) {
        return "❌ Error: " . $e->getMessage();
    }
});
