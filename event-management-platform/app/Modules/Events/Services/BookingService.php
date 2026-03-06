<?php

namespace App\Modules\Events\Services;

use App\Modules\Events\Models\Event;
use App\Modules\Events\Models\Booking;
use App\Modules\Events\Models\BookingGuest;
use App\Modules\Events\Models\TicketType;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookingService
{
    protected AvailabilityService $availabilityService;
    protected CapacityService $capacityService;

    public function __construct(
        AvailabilityService $availabilityService,
        CapacityService $capacityService
    ) {
        $this->availabilityService = $availabilityService;
        $this->capacityService = $capacityService;
    }

    /**
     * Create a new booking with guests.
     */
    public function createBooking(array $data): Booking
    {
        $event = Event::findOrFail($data['event_id']);

        // Validate availability
        if (!$this->availabilityService->hasAvailability(
            $event, 
            $data['tickets_count'], 
            $data['ticket_type_id'] ?? null
        )) {
            throw new \Exception('No availability for requested tickets.');
        }

        // Validate guest limits
        $guestValidation = $this->availabilityService->validateGuestLimits(
            $event,
            $data['tickets_count'],
            count($data['guests'] ?? [])
        );

        if (!empty($guestValidation)) {
            throw new \Exception(implode(' ', $guestValidation));
        }

        return DB::transaction(function () use ($event, $data) {
            // Create booking
            $booking = Booking::create([
                'booking_reference' => $this->generateBookingReference(),
                'event_id' => $event->id,
                'user_id' => auth()->id(),
                'ticket_type_id' => $data['ticket_type_id'] ?? null,
                'tickets_count' => $data['tickets_count'],
                'guest_count' => count($data['guests'] ?? []),
                'amount_paid' => $this->calculateAmount($event, $data),
                'currency' => $event->currency,
                'status' => $data['payment_method'] ? 'pending' : 'confirmed',
                'payment_method' => $data['payment_method'] ?? null,
                'special_requests' => $data['special_requests'] ?? null,
                'booking_date' => now(),
                'metadata' => [
                    'ip_address' => request()->ip(),
                    'user_agent' => request()->userAgent(),
                ]
            ]);

            // Add primary attendee
            $booking->addGuest([
                'first_name' => auth()->user()->first_name ?? auth()->user()->name,
                'last_name' => auth()->user()->last_name ?? '',
                'email' => auth()->user()->email,
                'phone' => auth()->user()->phone ?? null,
                'is_primary_attendee' => true,
            ]);

            // Add additional guests
            foreach ($data['guests'] ?? [] as $guestData) {
                $booking->addGuest($guestData);
            }

            // Update event attendees count if confirmed
            if ($booking->status === 'confirmed') {
                $event->increment('current_attendees', $booking->total_attendees);
                
                // Update ticket type sold count
                if ($booking->ticket_type_id) {
                    $booking->ticketType->increment('sold', $booking->tickets_count);
                }
            }

            return $booking;
        });
    }

    /**
     * Confirm booking after payment.
     */
    public function confirmBooking(Booking $booking): Booking
    {
        return DB::transaction(function () use ($booking) {
            $booking->update([
                'status' => 'confirmed'
            ]);

            $booking->event->increment('current_attendees', $booking->total_attendees);

            if ($booking->ticket_type_id) {
                $booking->ticketType->increment('sold', $booking->tickets_count);
            }

            // Process waitlist if event becomes full
            if ($booking->event->is_full) {
                // Waitlist notifications handled elsewhere
            }

            return $booking;
        });
    }

    /**
     * Generate unique booking reference.
     */
    protected function generateBookingReference(): string
    {
        do {
            $reference = strtoupper(Str::random(8));
        } while (Booking::where('booking_reference', $reference)->exists());

        return $reference;
    }

    /**
     * Calculate total amount for booking.
     */
    protected function calculateAmount(Event $event, array $data): float
    {
        if ($event->is_free) {
            return 0;
        }

        if (isset($data['ticket_type_id'])) {
            $ticketType = TicketType::find($data['ticket_type_id']);
            return $ticketType->price * $data['tickets_count'];
        }

        return $event->price * $data['tickets_count'];
    }
}