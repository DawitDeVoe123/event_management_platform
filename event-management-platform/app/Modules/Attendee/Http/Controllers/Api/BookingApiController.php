<?php

namespace App\Modules\Attendee\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Attendee\Models\Booking;
use App\Modules\Attendee\Models\TicketType;
use App\Modules\Events\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class BookingApiController extends Controller
{
    /**
     * Get user's bookings
     */
    public function index(Request $request)
    {
        $user = $request->user();
        
        $bookings = Booking::with(['event', 'ticketType'])
            ->where('user_id', $user->id)
            ->latest()
            ->paginate($request->per_page ?? 15);

        return response()->json([
            'success' => true,
            'data' => [
                'bookings' => $bookings->items(),
                'pagination' => [
                    'total' => $bookings->total(),
                    'per_page' => $bookings->perPage(),
                    'current_page' => $bookings->currentPage(),
                    'last_page' => $bookings->lastPage()
                ]
            ]
        ]);
    }

    /**
     * Create a new booking
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'event_id' => 'required|integer|exists:events,id',
            'ticket_type_id' => 'required|integer|exists:attendee_ticket_types,id',
            'quantity' => 'required|integer|min:1|max:10',
            'payment_method' => 'required|string|in:stripe,paypal,bank_transfer',
            'special_requests' => 'nullable|string|max:500'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $event = Event::findOrFail($request->event_id);
            $ticketType = TicketType::findOrFail($request->ticket_type_id);
            $unitPrice = (float) ($event->price ?? 0) + (float) ($ticketType->price ?? 0);
            $subtotal = $unitPrice * (int) $request->quantity;
            
            $booking = Booking::create([
                'booking_number' => Booking::generateBookingNumber(),
                'event_id' => $request->event_id,
                'user_id' => $request->user()->id,
                'ticket_type_id' => $request->ticket_type_id,
                'quantity' => $request->quantity,
                'unit_price' => $unitPrice,
                'total_price' => $subtotal,
                'final_price' => $subtotal,
                'status' => 'pending',
                'payment_status' => 'pending',
                'payment_method' => $request->payment_method,
                'booking_date' => now(),
                'special_requests' => $request->special_requests,
                'metadata' => [
                    'event_base_price' => (float) ($event->price ?? 0),
                    'ticket_addon_price' => (float) ($ticketType->price ?? 0),
                    'source' => 'api_booking',
                ],
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Booking created successfully',
                'data' => $booking->load(['event', 'ticketType'])
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Booking failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get booking details
     */
    public function show(Booking $booking, Request $request)
    {
        if ($booking->user_id !== $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $booking->load(['event', 'ticketType', 'tickets'])
        ]);
    }

    /**
     * Cancel a booking
     */
    public function cancel(Booking $booking, Request $request)
    {
        if ($booking->user_id !== $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 403);
        }

        if ($booking->status !== 'confirmed' && $booking->status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'This booking cannot be cancelled'
            ], 422);
        }

        $booking->update(['status' => 'cancelled']);

        return response()->json([
            'success' => true,
            'message' => 'Booking cancelled successfully'
        ]);
    }

    /**
     * Check event availability
     */
    public function checkAvailability($eventId, Request $request)
    {
        $event = Event::find($eventId);
        $eventBasePrice = (float) ($event?->price ?? 0);
        $ticketTypes = TicketType::where('status', 'active')
            ->orderByRaw("
                CASE
                    WHEN name = 'VIP' THEN 1
                    WHEN name = 'Early Bird' THEN 2
                    WHEN name = 'Regular' THEN 3
                    WHEN name = 'Group' THEN 4
                    ELSE 99
                END
            ")
            ->orderBy('name')
            ->get();

        $availability = $ticketTypes->map(function ($type) use ($eventBasePrice) {
            $ticketAddon = (float) ($type->price ?? 0);
            return [
                'id' => $type->id,
                'name' => $type->name,
                'ticket_addon_price' => $ticketAddon,
                'event_base_price' => $eventBasePrice,
                'unit_price' => $eventBasePrice + $ticketAddon,
                'available' => $type->quantity_available ?? 100,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => [
                'event_id' => $eventId,
                'ticket_types' => $availability
            ]
        ]);
    }
}
