<?php

namespace App\Modules\Attendee\Services;

use App\Modules\Attendee\Models\Booking;
use App\Modules\Attendee\Models\TicketType;
use App\Modules\Attendee\Models\DiscountCode;
use App\Modules\Attendee\Models\Waitlist;
use App\Modules\Attendee\Models\AttendeeSetting;
use App\Modules\Events\Models\Event;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BookingService
{
    protected $paymentService;
    protected $ticketService;
    
    public function __construct(
        PaymentService $paymentService,
        TicketService $ticketService
    ) {
        $this->paymentService = $paymentService;
        $this->ticketService = $ticketService;
    }
    
    /**
     * Create a new booking
     */
    public function createBooking(array $data)
    {
        DB::beginTransaction();
        
        try {
            $settings = AttendeeSetting::getGeneralSettings();
            $event = Event::findOrFail($data['event_id']);
            $ticketType = TicketType::findOrFail($data['ticket_type_id']);
            
            // Check availability
            if (!$this->checkAvailability($event, $ticketType, $data['quantity'])) {
                throw new \Exception('Not enough tickets available');
            }
            
            // Calculate price
            $totalPrice = $ticketType->price * $data['quantity'];
            $discount = $this->applyDiscount($data['discount_code'] ?? null, $totalPrice);
            
            // Calculate tax and fees
            $taxRate = AttendeeSetting::get('tax_rate', 0);
            $serviceFee = AttendeeSetting::get('service_fee', 0);
            
            $tax = ($totalPrice - $discount) * ($taxRate / 100);
            $fee = $serviceFee * $data['quantity'];
            $finalPrice = ($totalPrice - $discount) + $tax + $fee;
            
            // Create booking
            $booking = Booking::create([
                'event_id' => $data['event_id'],
                'user_id' => $data['user_id'] ?? auth()->id(),
                'ticket_type_id' => $data['ticket_type_id'],
                'quantity' => $data['quantity'],
                'unit_price' => $ticketType->price,
                'total_price' => $totalPrice,
                'discount_amount' => $discount,
                'tax_amount' => $tax,
                'fee_amount' => $fee,
                'final_price' => $finalPrice,
                'status' => $finalPrice > 0 ? 'pending' : 'confirmed',
                'payment_status' => $finalPrice > 0 ? 'pending' : 'paid',
                'payment_method' => $data['payment_method'] ?? null,
                'special_requests' => $data['special_requests'] ?? null,
                'expiry_date' => now()->addHours($settings['expiry_hours']),
                'metadata' => $data['metadata'] ?? []
            ]);
            
            // Auto-confirm free bookings
            if ($finalPrice == 0 && $settings['auto_confirm_free']) {
                $booking = $this->confirmBooking($booking);
            }
            
            // Log history
            $booking->history()->create([
                'action' => 'created',
                'user_id' => auth()->id(),
                'description' => 'Booking created'
            ]);
            
            DB::commit();
            
            event(new \App\Modules\Attendee\Events\BookingCreated($booking));
            
            return $booking;
            
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Booking creation failed: ' . $e->getMessage(), [
                'data' => $data,
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }
    
    /**
     * Confirm a booking
     */
    public function confirmBooking(Booking $booking)
    {
        DB::beginTransaction();
        
        try {
            $booking->update([
                'status' => 'confirmed',
                'payment_status' => 'paid'
            ]);
            
            // Generate tickets
            $this->ticketService->generateTickets($booking);
            
            // Remove from waitlist if exists
            Waitlist::where('event_id', $booking->event_id)
                ->where('user_id', $booking->user_id)
                ->delete();
            
            // Log history
            $booking->history()->create([
                'action' => 'confirmed',
                'user_id' => auth()->id(),
                'description' => 'Booking confirmed'
            ]);
            
            DB::commit();
            
            event(new \App\Modules\Attendee\Events\BookingConfirmed($booking));
            
            return $booking;
            
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Booking confirmation failed: ' . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Cancel a booking
     */
    public function cancelBooking(Booking $booking, $reason = null)
    {
        DB::beginTransaction();
        
        try {
            // Process refund if paid
            if ($booking->payment && $booking->payment->status === 'completed') {
                $this->paymentService->processRefund($booking->payment, $booking->final_price, $reason);
            }
            
            $booking->update(['status' => 'cancelled']);
            
            // Log history
            $booking->history()->create([
                'action' => 'cancelled',
                'user_id' => auth()->id(),
                'description' => $reason ?? 'Booking cancelled'
            ]);
            
            DB::commit();
            
            event(new \App\Modules\Attendee\Events\BookingCancelled($booking, $reason));
            
            return $booking;
            
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Booking cancellation failed: ' . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Check ticket availability
     */
    public function checkAvailability(Event $event, TicketType $ticketType, $quantity)
    {
        $booked = Booking::where('event_id', $event->id)
            ->where('ticket_type_id', $ticketType->id)
            ->whereIn('status', ['confirmed', 'pending'])
            ->sum('quantity');
            
        $available = $ticketType->quantity_available 
            ? $ticketType->quantity_available - $booked
            : PHP_INT_MAX;
            
        return $available >= $quantity;
    }
    
    /**
     * Get available seats for an event
     */
    public function getAvailableSeats(Event $event)
    {
        $booked = Booking::where('event_id', $event->id)
            ->whereIn('status', ['confirmed', 'pending'])
            ->sum('quantity');
            
        return $event->capacity - $booked;
    }
    
    /**
     * Apply discount code
     */
    protected function applyDiscount($code, $totalPrice)
    {
        if (!$code) {
            return 0;
        }
        
        $discount = DiscountCode::where('code', $code)
            ->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('valid_from')
                  ->orWhere('valid_from', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('valid_until')
                  ->orWhere('valid_until', '>=', now());
            })
            ->first();
            
        if (!$discount || ($discount->usage_limit && $discount->used_count >= $discount->usage_limit)) {
            return 0;
        }
        
        $amount = $discount->type === 'percentage'
            ? $totalPrice * ($discount->value / 100)
            : $discount->value;
            
        $discount->increment('used_count');
        
        return min($amount, $totalPrice);
    }
    
    /**
     * Add user to waitlist
     */
    public function addToWaitlist(Event $event, $ticketTypeId, $quantity = 1)
    {
        $lastPosition = Waitlist::where('event_id', $event->id)
            ->where('status', 'waiting')
            ->max('position') ?? 0;
            
        return Waitlist::create([
            'event_id' => $event->id,
            'user_id' => auth()->id(),
            'ticket_type_id' => $ticketTypeId,
            'quantity' => $quantity,
            'position' => $lastPosition + 1,
            'status' => 'waiting'
        ]);
    }
    
    /**
     * Process waitlist when seats become available
     */
    public function processWaitlist(Event $event, $availableSeats)
    {
        $waitlistEntries = Waitlist::where('event_id', $event->id)
            ->where('status', 'waiting')
            ->orderBy('position')
            ->get();
            
        $notified = 0;
        
        foreach ($waitlistEntries as $entry) {
            if ($availableSeats <= 0) break;
            
            if ($entry->quantity <= $availableSeats) {
                $entry->update([
                    'status' => 'notified',
                    'notified_at' => now()
                ]);
                
                $availableSeats -= $entry->quantity;
                $notified++;
                
                // Send notification to user
                // event(new WaitlistAvailable($entry));
            }
        }
        
        return $notified;
    }
    
    /**
     * Get booking statistics
     */
    public function getBookingStats($eventId = null)
    {
        $query = Booking::query();
        
        if ($eventId) {
            $query->where('event_id', $eventId);
        }
        
        return [
            'total' => (clone $query)->count(),
            'confirmed' => (clone $query)->where('status', 'confirmed')->count(),
            'pending' => (clone $query)->where('status', 'pending')->count(),
            'cancelled' => (clone $query)->where('status', 'cancelled')->count(),
            'checked_in' => (clone $query)->whereNotNull('checked_in_at')->count(),
            'revenue' => (clone $query)->where('status', 'confirmed')->sum('final_price'),
        ];
    }
}
