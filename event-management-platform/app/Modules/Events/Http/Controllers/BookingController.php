<?php

namespace App\Modules\Events\Http\Controllers;

use App\Modules\Core\Base\BaseController;
use App\Modules\Events\Models\Event;
use App\Modules\Attendee\Models\Booking;
use App\Modules\Events\Services\BookingService;
use App\Modules\Events\Services\AvailabilityService;
use App\Modules\Events\Http\Requests\StoreBookingRequest;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class BookingController extends BaseController
{
    protected BookingService $bookingService;
    protected AvailabilityService $availabilityService;

    public function __construct(
        BookingService $bookingService,
        AvailabilityService $availabilityService
    ) {
        $this->bookingService = $bookingService;
        $this->availabilityService = $availabilityService;
    }

    /**
     * Show booking form for an event.
     */
    public function create(Event $event): RedirectResponse
    {
        // Check if event is bookable
        if (!$event->isBookable()) {
            return redirect()->route('events.show', $event)
                ->with('error', 'This event is not available for booking.');
        }

        return redirect()->route('attendee.front.bookings.create', $event->id);
    }

    /**
     * Store a new booking.
     */
    public function store(StoreBookingRequest $request, Event $event): RedirectResponse
    {
        try {
            $booking = $this->bookingService->createBooking(array_merge(
                $request->validated(),
                ['event_id' => $event->id]
            ));

            return redirect()->route('events.booking.confirmation', $booking)
                ->with('success', 'Booking created successfully!');

        } catch (\Exception $e) {
            return back()
                ->with('error', 'Failed to create booking: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Show booking confirmation.
     */
    public function confirmation(Booking $booking): View
    {
        // Security: ensure user owns this booking
        if ($booking->user_id !== auth()->id()) {
            abort(403);
        }

        $booking->load(['event', 'guests', 'ticketType']);

        return view('events::booking.confirmation', compact('booking'));
    }

    /**
     * Cancel a booking.
     */
    public function cancel(Request $request, Booking $booking): RedirectResponse
    {
        // Security: ensure user owns this booking
        if ($booking->user_id !== auth()->id()) {
            abort(403);
        }

        $request->validate([
            'reason' => 'nullable|string|max:500',
        ]);

        try {
            $booking->cancel($request->reason);

            return redirect()->route('events.my-bookings')
                ->with('success', 'Booking cancelled successfully.');

        } catch (\Exception $e) {
            return back()->with('error', 'Failed to cancel booking: ' . $e->getMessage());
        }
    }

    /**
     * Show user's bookings.
     */
    public function myBookings(): View
    {
        $bookings = Booking::with(['event', 'ticketType'])
            ->where('user_id', auth()->id())
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return view('attendee::front.account.bookings', compact('bookings'));
    }
}
