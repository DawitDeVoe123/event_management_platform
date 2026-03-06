<?php

namespace App\Modules\Attendee\Models;

use Illuminate\Database\Eloquent\Model;

class CheckIn extends Model
{
    protected $table = 'attendee_check_ins';

    protected $fillable = [
        'booking_id',
        'ticket_id',
        'checked_in_by',
        'checked_in_at',
        'method',
        'ip_address',
    ];

    protected $casts = [
        'checked_in_at' => 'datetime',
    ];

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function ticket()
    {
        return $this->belongsTo(Ticket::class);
    }

    public function checker()
    {
        return $this->belongsTo(\App\Modules\Registration\Models\User::class, 'checked_in_by');
    }
}
