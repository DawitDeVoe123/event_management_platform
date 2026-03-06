<?php

namespace App\Modules\Attendee\Models;

use Illuminate\Database\Eloquent\Model;

class DiscountCode extends Model
{
    protected $table = 'attendee_discount_codes';

    protected $fillable = [
        'code',
        'type',
        'value',
        'description',
        'usage_limit',
        'used_count',
        'valid_from',
        'valid_until',
        'min_order_amount',
        'is_active',
    ];

    protected $casts = [
        'value' => 'float',
        'usage_limit' => 'integer',
        'used_count' => 'integer',
        'valid_from' => 'datetime',
        'valid_until' => 'datetime',
        'min_order_amount' => 'float',
        'is_active' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function isValid(?float $subtotal = null): bool
    {
        if (!$this->is_active) {
            return false;
        }

        if ($this->valid_from && now()->lt($this->valid_from)) {
            return false;
        }

        if ($this->valid_until && now()->gt($this->valid_until)) {
            return false;
        }

        if ($this->usage_limit !== null && $this->used_count >= $this->usage_limit) {
            return false;
        }

        if ($subtotal !== null && $this->min_order_amount !== null && $subtotal < $this->min_order_amount) {
            return false;
        }

        return true;
    }

    public function calculateDiscount(float $subtotal): float
    {
        $amount = $this->type === 'percentage'
            ? $subtotal * ($this->value / 100)
            : $this->value;

        return min($amount, $subtotal);
    }
}
