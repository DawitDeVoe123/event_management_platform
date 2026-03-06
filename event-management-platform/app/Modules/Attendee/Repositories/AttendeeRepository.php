<?php

namespace App\Modules\Attendee\Repositories;

use App\Modules\Registration\Models\User;
use Illuminate\Database\Eloquent\Builder;

class AttendeeRepository
{
    public function query(): Builder
    {
        return User::query()->whereHas('bookings');
    }

    public function paginateWithBookingCounts(int $perPage = 20)
    {
        return $this->query()
            ->withCount(['bookings' => function ($query) {
                $query->where('status', 'confirmed');
            }])
            ->paginate($perPage);
    }

    public function findWithBookings(int $userId): ?User
    {
        return User::with(['bookings' => function ($query) {
            $query->with(['event', 'ticketType'])->latest();
        }])->find($userId);
    }
}
