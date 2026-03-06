<?php

namespace App\Modules\Attendee\Observers;

use App\Modules\Attendee\Models\Booking;

class BookingObserver
{
    public function created(Booking $booking): void
    {
        $booking->history()->create([
            'action' => 'created',
            'user_id' => auth()->id(),
            'description' => 'Booking created',
            'new_values' => $booking->only(['status', 'payment_status', 'quantity', 'final_price']),
            'ip_address' => request()?->ip(),
        ]);
    }

    public function updated(Booking $booking): void
    {
        if (!$booking->wasChanged(['status', 'payment_status', 'checked_in_at'])) {
            return;
        }

        $booking->history()->create([
            'action' => 'updated',
            'user_id' => auth()->id(),
            'description' => 'Booking updated',
            'old_values' => [
                'status' => $booking->getOriginal('status'),
                'payment_status' => $booking->getOriginal('payment_status'),
                'checked_in_at' => $booking->getOriginal('checked_in_at'),
            ],
            'new_values' => [
                'status' => $booking->status,
                'payment_status' => $booking->payment_status,
                'checked_in_at' => $booking->checked_in_at,
            ],
            'ip_address' => request()?->ip(),
        ]);
    }
}
