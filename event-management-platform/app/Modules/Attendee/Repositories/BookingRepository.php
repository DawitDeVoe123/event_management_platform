<?php

namespace App\Modules\Attendee\Repositories;

use App\Modules\Attendee\Models\Booking;
use Illuminate\Database\Eloquent\Builder;

class BookingRepository
{
    public function query(): Builder
    {
        return Booking::query();
    }

    public function queryWithRelations(): Builder
    {
        return Booking::with(['event', 'user', 'ticketType', 'tickets', 'payment']);
    }

    public function findWithRelations(int $id): ?Booking
    {
        return $this->queryWithRelations()->find($id);
    }

    public function stats(?int $eventId = null): array
    {
        $query = $this->query();

        if ($eventId !== null) {
            $query->where('event_id', $eventId);
        }

        return [
            'total' => (clone $query)->count(),
            'confirmed' => (clone $query)->where('status', 'confirmed')->count(),
            'pending' => (clone $query)->where('status', 'pending')->count(),
            'cancelled' => (clone $query)->where('status', 'cancelled')->count(),
            'revenue' => (clone $query)->where('status', 'confirmed')->sum('final_price'),
        ];
    }
}
