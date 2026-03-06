<?php

namespace App\Modules\Attendee\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use App\Modules\Attendee\Models\CheckIn;

class AttendeeCheckedIn implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * The check-in instance.
     *
     * @var \App\Modules\Attendee\Models\CheckIn
     */
    public $checkIn;

    /**
     * Create a new event instance.
     */
    public function __construct(CheckIn $checkIn)
    {
        $this->checkIn = $checkIn;
    }

    /**
     * Get the channels the event should broadcast on.
     */
    public function broadcastOn(): array
    {
        return [
            new Channel('checkins'),
            new Channel('event.' . $this->checkIn->booking->event_id),
        ];
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'attendee.checked-in';
    }

    /**
     * Get the data to broadcast.
     */
    public function broadcastWith(): array
    {
        return [
            'id' => $this->checkIn->id,
            'booking_id' => $this->checkIn->booking_id,
            'ticket_id' => $this->checkIn->ticket_id,
            'event_id' => $this->checkIn->booking->event_id,
            'attendee_name' => $this->checkIn->booking->user->name ?? null,
            'checked_in_at' => $this->checkIn->checked_in_at->toISOString(),
            'method' => $this->checkIn->method,
        ];
    }
}