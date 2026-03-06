<?php

namespace App\Modules\Attendee\Http\Middleware;

use App\Modules\Attendee\Models\Booking;
use Closure;
use Illuminate\Http\Request;

class CheckBookingAccess
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $booking = $request->route('booking');

        if (is_string($booking) || is_int($booking)) {
            $booking = Booking::find($booking);
            if (!$booking) {
                abort(404, 'Booking not found.');
            }
            $request->route()->setParameter('booking', $booking);
        }
        
        if (!$booking) {
            return $next($request);
        }
        
        // Admin can access any booking
        if (auth()->check() && (auth()->user()->hasRole('admin') || auth()->user()->hasRole('super-admin'))) {
            return $next($request);
        }
        
        // Check if booking belongs to the authenticated user
        if ($booking->user_id !== auth()->id()) {
            abort(403, 'Unauthorized access to this booking.');
        }
        
        return $next($request);
    }
}
