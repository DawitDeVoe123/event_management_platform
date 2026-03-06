<?php

namespace App\Modules\Attendee\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Modules\Attendee\Models\Booking;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function dashboard()
    {
        $user = auth()->user();

        $recentBookings = Booking::with(['event', 'ticketType'])
            ->where('user_id', $user->id)
            ->latest()
            ->limit(5)
            ->get();

        $stats = [
            'total_bookings' => Booking::where('user_id', $user->id)->count(),
            'upcoming_events' => Booking::where('user_id', $user->id)
                ->whereHas('event', function ($q) {
                    $q->where('start_date', '>', now());
                })
                ->count(),
            'total_spent' => (float) Booking::where('user_id', $user->id)
                ->whereIn('status', ['confirmed', 'completed'])
                ->sum('final_price'),
            'recent_bookings' => $recentBookings,
        ];

        return view('attendee::front.account.dashboard', compact('stats'));
    }

    public function bookings()
    {
        $bookings = Booking::with(['event', 'ticketType'])
            ->where('user_id', auth()->id())
            ->latest()
            ->paginate(10);

        return view('attendee::front.account.bookings', compact('bookings'));
    }

    public function profile()
    {
        $user = auth()->user()->load('profile');

        return view('attendee::front.account.profile', compact('user'));
    }

    public function updateProfile(Request $request)
    {
        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . auth()->id(),
            'phone' => 'nullable|string|max:20',
            'avatar' => 'nullable|image|max:2048',
            'profile_photo' => 'nullable|image|max:2048',
        ]);

        $user = auth()->user();

        $user->update([
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? $user->phone,
        ]);

        $profileData = [];
        if ($request->hasFile('avatar')) {
            $profileData['profile_photo'] = $request->file('avatar')->store('profiles', 'public');
        } elseif ($request->hasFile('profile_photo')) {
            $profileData['profile_photo'] = $request->file('profile_photo')->store('profiles', 'public');
        }

        if (!empty($profileData)) {
            $user->profile()->updateOrCreate(
                ['user_id' => $user->id],
                $profileData
            );
        }

        return redirect()->route('attendee.front.account.profile')->with('success', 'Profile updated successfully.');
    }
}
