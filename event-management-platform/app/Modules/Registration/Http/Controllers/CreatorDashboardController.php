<?php

namespace App\Modules\Registration\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Modules\Events\Models\Event;
use App\Modules\Attendee\Models\Booking;

class CreatorDashboardController extends Controller
{
    /**
     * Display the creator dashboard.
     */
    public function index()
    {
        $user = Auth::user();
        
        // Check if user is a creator
        if (!$user->isEventCreator()) {
            abort(403, 'Unauthorized access.');
        }
        
        // Check if creator is approved
        if (!$user->is_approved) {
            return redirect()->route('creator.pending')
                ->with('info', 'Your account is pending approval.');
        }
        
        // Get creator's events
        $events = Event::where('user_id', $user->id)
            ->withCount('bookings')
            ->withSum('bookings', 'final_price')
            ->orderBy('created_at', 'desc')
            ->paginate(10);
        
        // Calculate statistics (without Attendee module)
        $statistics = [
            'total_events' => Event::where('user_id', $user->id)->count(),
            'active_events' => Event::where('user_id', $user->id)
                ->where('status', 'published')
                ->where('start_date', '>', now())
                ->count(),
            'total_bookings' => Booking::whereHas('event', function ($q) use ($user) {
                $q->where('user_id', $user->id);
            })->whereIn('status', ['pending', 'confirmed'])->sum('quantity'),
            'total_revenue' => Booking::whereHas('event', function ($q) use ($user) {
                $q->where('user_id', $user->id);
            })->where('status', 'confirmed')->sum('final_price'),
        ];
        
        // Get recent bookings
        $recentBookings = Booking::whereHas('event', function ($q) use ($user) {
                $q->where('user_id', $user->id);
            })
            ->with('event', 'user')
            ->latest()
            ->limit(8)
            ->get();
        
        // Analytics for charts (last 7 days)
        $bookingsOverTime = collect();
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->copy()->subDays($i);
            $dayBookings = Booking::whereHas('event', function ($q) use ($user) {
                    $q->where('user_id', $user->id);
                })
                ->whereDate('created_at', $date)
                ->whereIn('status', ['pending', 'confirmed'])
                ->get(['quantity', 'final_price', 'status']);

            $bookingsOverTime->push((object) [
                'date' => $date->format('M d'),
                'count' => (int) $dayBookings->sum('quantity'),
                'revenue' => (float) $dayBookings->where('status', 'confirmed')->sum('final_price'),
            ]);
        }

        $analytics = [
            'bookings_over_time' => $bookingsOverTime
        ];
        
        // Events by status for pie chart
        $statuses = Event::where('user_id', $user->id)
            ->selectRaw('status, count(*) as count')
            ->groupBy('status')
            ->get();
        
        return view('registration::creator.dashboard', compact(
            'user', 
            'events', 
            'statistics', 
            'recentBookings', 
            'analytics', 
            'statuses'
        ));
    }

    /**
     * Display creator analytics.
     */
    public function analytics()
    {
        $user = Auth::user();
        
        // Check if user is a creator
        if (!$user->isEventCreator()) {
            abort(403, 'Unauthorized access.');
        }
        
        // Check if creator is approved
        if (!$user->is_approved) {
            return redirect()->route('creator.pending')
                ->with('info', 'Your account is pending approval.');
        }
        
        return view('registration::creator.analytics', compact('user'));
    }

    /**
     * Display event bookings for creators.
     */
    public function eventBookings($eventId)
    {
        $user = Auth::user();
        
        // Check if user is a creator
        if (!$user->isEventCreator()) {
            abort(403, 'Unauthorized access.');
        }
        
        // Check if creator is approved
        if (!$user->is_approved) {
            return redirect()->route('creator.pending')
                ->with('info', 'Your account is pending approval.');
        }
        
        $event = Event::where('user_id', $user->id)->findOrFail($eventId);
        
        return view('registration::creator.event-bookings', compact('event'));
    }

   /**
 * Display pending approval page.
 */
public function pending()
{
    // If user is logged in
    if (auth()->check()) {
        $user = auth()->user();
        
        // If user is an attendee, redirect to home
        if ($user->user_type === 'attendee') {
            return redirect()->route('home')
                ->with('info', 'You are already registered as an attendee.');
        }
        
        // If user is an approved creator, redirect to dashboard
        if ($user->isEventCreator() && $user->is_approved) {
            return redirect()->route('creator.dashboard');
        }
        
        // If user is an unapproved creator, show pending page
        if ($user->isEventCreator() && !$user->is_approved) {
            return view('registration::creator.pending', compact('user'));
        }
    }
    
    // For unauthenticated users (newly registered creators)
    return view('registration::creator.pending');
}
}
