<?php

namespace App\Modules\Events\Repositories;

use App\Modules\Core\Base\BaseRepository;
use App\Modules\Events\Models\Booking;

class BookingRepository extends BaseRepository implements BookingRepositoryInterface
{
    public function __construct(Booking $model)
    {
        parent::__construct($model);
    }

    public function findByReference(string $reference)
    {
        return $this->model->where('booking_reference', $reference)->first();
    }

    public function getUserBookings(int $userId)
    {
        return $this->model->where('user_id', $userId)
            ->with('event')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function getEventBookings(int $eventId)
    {
        return $this->model->where('event_id', $eventId)
            ->with('user')
            ->orderBy('created_at', 'desc')
            ->get();
    }
}