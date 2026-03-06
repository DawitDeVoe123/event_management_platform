<?php

namespace App\Modules\Events\Services;

use App\Modules\Events\Models\Event;
use App\Modules\Events\Models\TicketType;
use App\Modules\Events\Models\Waitlist;
use Illuminate\Support\Facades\DB;

class AvailabilityService
{
    /**
     * Check if event has available spots.
     */
    public function hasAvailability(Event $event, int $requestedTickets = 1, ?int $ticketTypeId = null): bool
    {
        if ($ticketTypeId) {
            return $this->ticketTypeHasAvailability($ticketTypeId, $requestedTickets);
        }

        if (!$event->max_attendees) {
            return true; // Unlimited capacity
        }

        $currentTotal = $event->current_attendees;
        
        // Include pending bookings in availability check if configured
        if (config('events.include_pending_in_availability', true)) {
            $pendingBookings = $event->bookings()
                ->where('status', 'pending')
                ->sum(DB::raw('tickets_count + COALESCE(guest_count, 0)'));
            $currentTotal += $pendingBookings;
        }

        return ($currentTotal + $requestedTickets) <= $event->max_attendees;
    }

    /**
     * Check if specific ticket type has availability.
     */
    public function ticketTypeHasAvailability(int $ticketTypeId, int $requestedTickets = 1): bool
    {
        $ticketType = TicketType::find($ticketTypeId);
        
        if (!$ticketType || !$ticketType->is_active) {
            return false;
        }

        // Check sales period
        if ($ticketType->sales_start_at && now()->lt($ticketType->sales_start_at)) {
            return false;
        }
        
        if ($ticketType->sales_end_at && now()->gt($ticketType->sales_end_at)) {
            return false;
        }

        // Check quantity
        if ($ticketType->quantity === null) {
            return true; // Unlimited
        }

        $available = $ticketType->quantity - $ticketType->sold;
        
        // Check max per order
        if ($ticketType->max_per_order && $requestedTickets > $ticketType->max_per_order) {
            return false;
        }

        // Check min per order
        if ($requestedTickets < $ticketType->min_per_order) {
            return false;
        }

        return $available >= $requestedTickets;
    }

    /**
     * Get detailed availability for an event.
     */
    public function getDetailedAvailability(Event $event): array
    {
        $availability = [
            'overall' => [
                'total_capacity' => $event->max_attendees,
                'current_attendees' => $event->current_attendees,
                'available_spots' => $event->available_spots,
                'is_full' => $event->is_full,
                'percentage_filled' => $event->max_attendees 
                    ? round(($event->current_attendees / $event->max_attendees) * 100, 2)
                    : null,
            ],
            'per_ticket_type' => [],
            'waitlist' => [
                'enabled' => $event->enable_waitlist,
                'current_count' => $event->current_waitlist,
                'capacity' => $event->waitlist_capacity,
                'is_full' => $event->waitlist_capacity 
                    ? $event->current_waitlist >= $event->waitlist_capacity
                    : false,
            ]
        ];

        foreach ($event->ticketTypes as $ticketType) {
            $availability['per_ticket_type'][] = [
                'id' => $ticketType->id,
                'name' => $ticketType->name,
                'price' => $ticketType->price,
                'total' => $ticketType->quantity,
                'sold' => $ticketType->sold,
                'available' => $ticketType->quantity ? $ticketType->quantity - $ticketType->sold : null,
                'max_per_order' => $ticketType->max_per_order,
                'min_per_order' => $ticketType->min_per_order,
                'is_available' => $this->ticketTypeHasAvailability($ticketType->id),
            ];
        }

        return $availability;
    }

    /**
     * Check guest limits for booking.
     */
    public function validateGuestLimits(Event $event, int $primaryAttendees, int $guests): array
    {
        $errors = [];

        // Check if guests are allowed
        if ($guests > 0 && !$event->allow_guests) {
            $errors[] = 'This event does not allow guests.';
        }

        // Check max guests per attendee
        if ($event->max_guests_per_attendee > 0) {
            $maxGuestsTotal = $primaryAttendees * $event->max_guests_per_attendee;
            if ($guests > $maxGuestsTotal) {
                $errors[] = "Maximum {$maxGuestsTotal} guests allowed for {$primaryAttendees} attendees.";
            }
        }

        // Check min/max attendees per booking
        if ($primaryAttendees < $event->min_attendees_per_booking) {
            $errors[] = "Minimum {$event->min_attendees_per_booking} attendees required per booking.";
        }

        if ($event->max_attendees_per_booking && $primaryAttendees > $event->max_attendees_per_booking) {
            $errors[] = "Maximum {$event->max_attendees_per_booking} attendees allowed per booking.";
        }

        return $errors;
    }

    /**
     * Add user to waitlist.
     */
    public function addToWaitlist(Event $event, int $userId, int $requestedTickets = 1, array $preferences = []): Waitlist
    {
        // Check if already on waitlist
        $existing = Waitlist::where('event_id', $event->id)
            ->where('user_id', $userId)
            ->whereIn('status', ['waiting', 'offered'])
            ->first();

        if ($existing) {
            throw new \Exception('You are already on the waitlist for this event.');
        }

        // Check waitlist capacity
        if ($event->waitlist_capacity && $event->current_waitlist >= $event->waitlist_capacity) {
            throw new \Exception('Waitlist is full.');
        }

        return DB::transaction(function () use ($event, $userId, $requestedTickets, $preferences) {
            $waitlist = Waitlist::create([
                'event_id' => $event->id,
                'user_id' => $userId,
                'requested_tickets' => $requestedTickets,
                'preferences' => $preferences,
                'status' => 'waiting',
                'priority' => $this->calculateWaitlistPriority($event, $userId),
            ]);

            $event->increment('current_waitlist');

            return $waitlist;
        });
    }

    /**
     * Process waitlist when spots become available.
     */
    public function processWaitlist(Event $event, int $availableSpots): int
    {
        $notified = 0;

        $waitingUsers = Waitlist::where('event_id', $event->id)
            ->where('status', 'waiting')
            ->orderBy('priority', 'desc')
            ->orderBy('created_at')
            ->get();

        foreach ($waitingUsers as $waitlist) {
            if ($availableSpots <= 0) {
                break;
            }

            if ($waitlist->requested_tickets <= $availableSpots) {
                // Notify user of available spots
                $waitlist->update([
                    'status' => 'offered',
                    'offered_at' => now(),
                    'expires_at' => now()->addHours(48), // 48 hours to claim
                    'notified_at' => now(),
                ]);

                // Send notification
                // $waitlist->user->notify(new WaitlistSpotAvailableNotification($event, $waitlist));

                $availableSpots -= $waitlist->requested_tickets;
                $notified++;
            }
        }

        return $notified;
    }

    /**
     * Calculate waitlist priority.
     */
    protected function calculateWaitlistPriority(Event $event, int $userId): int
    {
        $priority = 0;

        // Previous attendees get higher priority
        $previousBookings = Booking::where('user_id', $userId)
            ->whereHas('event', function ($query) use ($event) {
                $query->where('user_id', $event->user_id); // Same organizer
            })->count();

        $priority += $previousBookings * 10;

        // Event creator/organizer? (unlikely but possible)
        if ($event->user_id === $userId) {
            $priority += 100;
        }

        return $priority;
    }
}