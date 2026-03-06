<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Events\Http\Controllers\Admin\VendorController;
use App\Modules\Events\Http\Controllers\Admin\BookingManagementController;
use App\Modules\Events\Http\Controllers\Admin\CategoryManagementController;

Route::group(['prefix' => 'admin/events', 'as' => 'admin.events.', 'middleware' => ['auth', 'role:admin|super-admin|superadmin']], function () {
    
    // MAIN ADMIN EVENTS ROUTES
    Route::get('/', function () {
        $events = \App\Modules\Events\Models\Event::orderBy('start_date', 'desc')->paginate(15);
        return view('events::admin.events.index', compact('events'));
    })->name('index');
    
    Route::get('/create', function () {
        \App\Modules\Events\Models\EventCategory::ensureDefaultCategories();
        $categories = \App\Modules\Events\Models\EventCategory::active()->ordered()->get();
        return view('events::create', compact('categories'));
    })->name('create');
    
    // FIXED: Now using admin edit view
    Route::get('/{event:id}/edit', function (\App\Modules\Events\Models\Event $event) {
        \App\Modules\Events\Models\EventCategory::ensureDefaultCategories();
        $categories = \App\Modules\Events\Models\EventCategory::active()->ordered()->get();
        return view('events::admin.events.edit', compact('event', 'categories'));
    })->name('edit');
    
    // ADDED: Update route
    Route::put('/{event:id}', function (\App\Modules\Events\Models\Event $event) {
        $data = request()->validate([
            'category_id' => 'required|exists:event_categories,id',
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'short_description' => 'nullable|string|max:500',
            'venue' => 'required|string|max:255',
            'address' => 'required|string|max:255',
            'city' => 'required|string|max:100',
            'country' => 'required|string|max:100',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'registration_deadline' => 'nullable|date|before:start_date',
            'max_attendees' => 'nullable|integer|min:1',
            'price' => 'nullable|numeric|min:0',
            'currency' => 'required_with:price|string|size:3',
            'is_virtual' => 'nullable|boolean',
            'virtual_link' => 'nullable|url',
            'status' => 'required|in:draft,published,cancelled',
            'is_featured' => 'nullable|boolean',
            'media' => 'nullable|array',
            'media.*' => 'image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $data['is_virtual'] = request()->boolean('is_virtual');
        $data['is_featured'] = request()->boolean('is_featured');
        $event->update($data);

        if (request()->hasFile('media')) {
            $hasPrimary = $event->media()->where('is_primary', true)->exists();
            $lastSort = (int) ($event->media()->max('sort_order') ?? -1);

            foreach (request()->file('media') as $index => $mediaFile) {
                $path = $mediaFile->store('events/' . $event->id, 'public');
                $event->media()->create([
                    'path' => $path,
                    'type' => 'image',
                    'mime_type' => $mediaFile->getMimeType(),
                    'size' => $mediaFile->getSize(),
                    'is_primary' => !$hasPrimary && $index === 0,
                    'sort_order' => $lastSort + $index + 1,
                ]);
            }
        }

        return redirect()->route('admin.events.index')->with('success', 'Event updated successfully!');
    })->name('update');
    
    // Publish route
    Route::post('/{event:id}/publish', function (\App\Modules\Events\Models\Event $event) {
        $event->update(['status' => 'published']);
        return redirect()->route('admin.events.index')->with('success', 'Event published successfully!');
    })->name('publish');
    
    // Delete route
    Route::delete('/{event:id}', function (\App\Modules\Events\Models\Event $event) {
        $event->delete();
        return redirect()->route('admin.events.index')->with('success', 'Event deleted successfully!');
    })->name('destroy');

    // Category Management
    Route::group(['prefix' => 'categories', 'as' => 'categories.'], function () {
        Route::get('/', [CategoryManagementController::class, 'index'])
            ->middleware('permission:view categories')
            ->name('index');
        Route::get('/create', [CategoryManagementController::class, 'create'])
            ->middleware('permission:create categories')
            ->name('create');
        Route::post('/', [CategoryManagementController::class, 'store'])
            ->middleware('permission:create categories')
            ->name('store');
        Route::get('/{category}/edit', [CategoryManagementController::class, 'edit'])
            ->middleware('permission:edit categories')
            ->name('edit');
        Route::put('/{category}', [CategoryManagementController::class, 'update'])
            ->middleware('permission:edit categories')
            ->name('update');
        Route::delete('/{category}', [CategoryManagementController::class, 'destroy'])
            ->middleware('permission:delete categories')
            ->name('destroy');
    });
    
    // Vendor Management
    Route::group(['prefix' => 'vendors', 'as' => 'vendors.'], function () {
        Route::get('/', [VendorController::class, 'index'])->name('index');
        Route::get('/{vendor}', [VendorController::class, 'show'])->name('show');
        Route::post('/{vendor}/approve', [VendorController::class, 'approve'])->name('approve');
        Route::post('/{vendor}/reject', [VendorController::class, 'reject'])->name('reject');
        Route::post('/{vendor}/suspend', [VendorController::class, 'suspend'])->name('suspend');
        Route::post('/{vendor}/reactivate', [VendorController::class, 'reactivate'])->name('reactivate');
        Route::get('/{vendor}/events', [VendorController::class, 'events'])->name('events');
        Route::get('/{vendor}/earnings', [VendorController::class, 'earnings'])->name('earnings');
    });

    // Booking Management
    Route::group(['prefix' => 'bookings', 'as' => 'bookings.'], function () {
        Route::get('/', [BookingManagementController::class, 'index'])->name('index');
        Route::get('/waitlist', [BookingManagementController::class, 'waitlist'])->name('waitlist');
        Route::get('/analytics', [BookingManagementController::class, 'analytics'])->name('analytics');
        Route::get('/export', [BookingManagementController::class, 'export'])->name('export');
        Route::get('/{booking}', [BookingManagementController::class, 'show'])->name('show');
        Route::put('/{booking}/status', [BookingManagementController::class, 'updateStatus'])->name('update-status');
        Route::post('/check-in/{booking}', [BookingManagementController::class, 'checkIn'])->name('check-in');
        Route::post('/bulk-check-in', [BookingManagementController::class, 'bulkCheckIn'])->name('bulk-check-in');
    });
});
