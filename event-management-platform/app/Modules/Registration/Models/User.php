<?php

namespace App\Modules\Registration\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Database\Eloquent\SoftDeletes;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles, SoftDeletes;

    protected $table = 'users';

    protected $fillable = [
        'first_name',
        'last_name',
        'username',
        'email',
        'password',
        'age',
        'user_type',
        'organization_name',
        'phone',
        'tax_id',
        'is_approved',
        'approved_at',
        'approved_by',
        'is_active',
        'email_verified_at',
        'last_login_at',
        'last_login_ip'
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'last_login_at' => 'datetime',
        'approved_at' => 'datetime',
        'age' => 'integer',
        'is_active' => 'boolean',
        'is_approved' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    protected $appends = [
        'full_name',
        'is_verified',
        'account_age_days',
        'dashboard_url'
    ];

    public function getFullNameAttribute(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    public function getIsVerifiedAttribute(): bool
    {
        return !is_null($this->email_verified_at);
    }

    public function getAccountAgeDaysAttribute(): int
    {
        return $this->created_at->diffInDays(now());
    }

    public function getDashboardUrlAttribute(): string
    {
        if ($this->isEventCreator() && $this->is_approved) {
            return route('creator.dashboard');
        }
        return route('attendee.dashboard');
    }

    public function isAttendee(): bool
    {
        return $this->user_type === 'attendee';
    }

    public function isEventCreator(): bool
    {
        $normalizedType = str_replace('-', '_', strtolower(trim((string) $this->user_type)));

        return in_array($normalizedType, ['event_creator', 'creator'], true)
            || $this->hasAnyRole(['event-creator', 'event_creator']);
    }

    public function isApprovedCreator(): bool
    {
        return $this->isEventCreator() && $this->is_approved === true;
    }

    public function canCreateEvents(): bool
    {
        return $this->isApprovedCreator() || $this->hasRole('super-admin') || $this->hasRole('admin');
    }

    public function profile()
    {
        return $this->hasOne(UserProfile::class);
    }

    public function createdEvents()
    {
        return $this->hasMany(\App\Modules\Events\Models\Event::class, 'user_id');
    }

    public function bookings()
    {
        return $this->hasMany(\App\Modules\Attendee\Models\Booking::class, 'user_id');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function updateLastLogin(): void
    {
        $this->update([
            'last_login_at' => now(),
            'last_login_ip' => request()->ip()
        ]);
    }

    public function approve($adminId): void
    {
        $this->update([
            'is_approved' => true,
            'approved_at' => now(),
            'approved_by' => $adminId
        ]);

        try {
            $this->assignRole('event-creator');
        } catch (\Exception $e) {
            $this->assignRole('event_creator');
        }
    }

    public function reject(): void
    {
        $this->update([
            'is_approved' => false,
            'approved_at' => null,
            'approved_by' => null
        ]);
    }

    public function scopeAttendees($query)
    {
        return $query->where('user_type', 'attendee');
    }

    public function scopeEventCreators($query)
    {
        return $query->where('user_type', 'event_creator');
    }

    public function scopePendingApproval($query)
    {
        return $query->where('user_type', 'event_creator')
                     ->where('is_approved', false);
    }

    public function scopeApprovedCreators($query)
    {
        return $query->where('user_type', 'event_creator')
                     ->where('is_approved', true);
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($user) {
            if (empty($user->username)) {
                $user->username = self::generateUniqueUsername($user->first_name, $user->last_name);
            }
        });

        static::created(function ($user) {
            try {
                $user->profile()->create([]);
            } catch (\Exception $e) {
                // Profile table might not exist yet
            }
            
            if ($user->user_type === 'attendee') {
                try {
                    $user->assignRole('attendee');
                } catch (\Exception $e) {
                    // Roles might not be set up yet
                }
            }
        });
    }

    private static function generateUniqueUsername($firstName, $lastName)
    {
        $base = strtolower($firstName . '.' . $lastName);
        $username = $base;
        $counter = 1;
        
        while (self::where('username', $username)->exists()) {
            $username = $base . $counter;
            $counter++;
        }
        
        return $username;
    }
}
