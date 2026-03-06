<?php

namespace App\Modules\Attendee\Services;

use App\Modules\Attendee\Models\CheckIn;
use App\Modules\Attendee\Models\Ticket;
use App\Modules\Attendee\Models\Booking;
use App\Modules\Attendee\Events\AttendeeCheckedIn;
use Illuminate\Support\Facades\DB;

class CheckInService
{
    /**
     * Process a single check-in
     */
    public function processCheckIn(Ticket $ticket, $method = 'qr', $metadata = [])
    {
        DB::beginTransaction();
        
        try {
            if ($ticket->checked_in_at) {
                throw new \Exception('Ticket already checked in');
            }
            
            // Check if event is today
            if (!$ticket->booking->event->isToday()) {
                throw new \Exception('Check-in only available on event day');
            }
            
            $checkIn = CheckIn::create([
                'booking_id' => $ticket->booking_id,
                'ticket_id' => $ticket->id,
                'checked_in_by' => auth()->id(),
                'checked_in_at' => now(),
                'method' => $method,
                'ip_address' => request()->ip()
            ]);
            
            $ticket->update([
                'checked_in_at' => now(),
                'checked_in_by' => auth()->id(),
                'status' => 'used'
            ]);
            
            // Check if all tickets for booking are checked in
            $booking = $ticket->booking;
            $allCheckedIn = $booking->tickets()->whereNull('checked_in_at')->count() === 0;
            
            if ($allCheckedIn) {
                $booking->update([
                    'checked_in_at' => now(),
                    'checked_in_by' => auth()->id()
                ]);
            }
            
            DB::commit();
            
            event(new AttendeeCheckedIn($checkIn));
            
            return $checkIn;
            
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
    
    /**
     * Process bulk check-ins
     */
    public function bulkCheckIn(array $ticketIds)
    {
        $results = [
            'success' => [],
            'failed' => []
        ];
        
        foreach ($ticketIds as $ticketId) {
            try {
                $ticket = Ticket::findOrFail($ticketId);
                $checkIn = $this->processCheckIn($ticket, 'bulk');
                $results['success'][] = [
                    'id' => $ticketId,
                    'ticket_number' => $ticket->ticket_number,
                    'attendee' => $ticket->attendee_name
                ];
            } catch (\Exception $e) {
                $results['failed'][] = [
                    'id' => $ticketId,
                    'error' => $e->getMessage()
                ];
            }
        }
        
        return $results;
    }
    
    /**
     * Get check-in statistics
     */
    public function getCheckInStats($eventId = null)
    {
        $query = CheckIn::query();
        
        if ($eventId) {
            $query->whereHas('booking', function ($q) use ($eventId) {
                $q->where('event_id', $eventId);
            });
        }
        
        return [
            'today' => (clone $query)->whereDate('checked_in_at', today())->count(),
            'this_week' => (clone $query)->whereBetween('checked_in_at', [now()->startOfWeek(), now()->endOfWeek()])->count(),
            'this_month' => (clone $query)->whereMonth('checked_in_at', now()->month)->count(),
            'total' => (clone $query)->count(),
            'by_method' => [
                'qr' => (clone $query)->where('method', 'qr')->count(),
                'manual' => (clone $query)->where('method', 'manual')->count(),
                'api' => (clone $query)->where('method', 'api')->count(),
                'bulk' => (clone $query)->where('method', 'bulk')->count(),
            ]
        ];
    }
}
