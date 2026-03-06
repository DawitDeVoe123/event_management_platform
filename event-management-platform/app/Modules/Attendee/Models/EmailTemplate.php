<?php

namespace App\Modules\Attendee\Models;

use Illuminate\Database\Eloquent\Model;

class EmailTemplate extends Model
{
    protected $table = 'attendee_email_templates';

    protected $fillable = [
        'name',
        'type',
        'subject',
        'content',
        'is_active',
        'is_default',
        'variables',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_default' => 'boolean',
        'variables' => 'array',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeDefaultForType($query, string $type)
    {
        return $query->where('type', $type)->where('is_default', true);
    }
}
