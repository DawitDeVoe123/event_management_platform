<?php

namespace App\Modules\Attendee\Models;

use Illuminate\Database\Eloquent\Model;

class Waitlist extends Model
{
    protected $table = 'attendee_waitlists';

    protected $fillable = [
        'event_id',
        'user_id',
        'ticket_type_id',
        'quantity',
        'position',
        'status',
        'notified_at',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'position' => 'integer',
        'notified_at' => 'datetime',
    ];

    public function event()
    {
        return $this->belongsTo(\App\Modules\Events\Models\Event::class);
    }

    public function user()
    {
        return $this->belongsTo(\App\Modules\Registration\Models\User::class);
    }

    public function ticketType()
    {
        return $this->belongsTo(TicketType::class);
    }
}
