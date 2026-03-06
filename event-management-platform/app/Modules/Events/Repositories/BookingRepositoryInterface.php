<?php

namespace App\Modules\Events\Repositories;

use App\Modules\Core\Interfaces\RepositoryInterface;

interface BookingRepositoryInterface extends RepositoryInterface
{
    public function findByReference(string $reference);
    public function getUserBookings(int $userId);
    public function getEventBookings(int $eventId);
}