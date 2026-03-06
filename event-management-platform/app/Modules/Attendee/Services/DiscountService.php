<?php

namespace App\Modules\Attendee\Services;

use App\Modules\Attendee\Models\DiscountCode;

class DiscountService
{
    /**
     * Validate and calculate discount
     */
    public function validateAndCalculate($code, $eventId, $ticketTypeId, $quantity, $subtotal)
    {
        $discount = DiscountCode::where('code', $code)
            ->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('valid_from')
                  ->orWhere('valid_from', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('valid_until')
                  ->orWhere('valid_until', '>=', now());
            })
            ->first();
            
        if (!$discount) {
            return [
                'valid' => false,
                'message' => 'Invalid discount code'
            ];
        }
        
        if ($discount->usage_limit && $discount->used_count >= $discount->usage_limit) {
            return [
                'valid' => false,
                'message' => 'Discount code usage limit exceeded'
            ];
        }
        
        if ($discount->min_order_amount && $subtotal < $discount->min_order_amount) {
            return [
                'valid' => false,
                'message' => 'Minimum order amount not met'
            ];
        }
        
        $discountAmount = $discount->type === 'percentage'
            ? $subtotal * ($discount->value / 100)
            : $discount->value;
            
        // Increment used count
        $discount->increment('used_count');
            
        return [
            'valid' => true,
            'code' => $discount->code,
            'type' => $discount->type,
            'value' => $discount->value,
            'amount' => $discountAmount,
            'message' => 'Discount applied successfully'
        ];
    }
    
    /**
     * Validate discount code
     */
    public function validateCode($code, $eventId = null, $ticketTypeId = null)
    {
        $query = DiscountCode::where('code', $code)
            ->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('valid_from')
                  ->orWhere('valid_from', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('valid_until')
                  ->orWhere('valid_until', '>=', now());
            });
            
        if ($eventId) {
            // Event-specific discount constraints are not modeled in this schema.
        }
        
        if ($ticketTypeId) {
            // Ticket-specific discount constraints are not modeled in this schema.
        }
        
        $discount = $query->first();
        
        if (!$discount) {
            return [
                'valid' => false,
                'message' => 'Invalid discount code'
            ];
        }
        
        if ($discount->usage_limit && $discount->used_count >= $discount->usage_limit) {
            return [
                'valid' => false,
                'message' => 'Discount code usage limit exceeded'
            ];
        }
        
        return [
            'valid' => true,
            'discount' => $discount
        ];
    }
    
    /**
     * Get discount statistics
     */
    public function getDiscountStats()
    {
        return [
            'total' => DiscountCode::count(),
            'active' => DiscountCode::where('is_active', true)->count(),
            'expired' => DiscountCode::where('valid_until', '<', now())->count(),
            'total_used' => DiscountCode::sum('used_count'),
        ];
    }
}
