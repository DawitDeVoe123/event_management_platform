<?php

namespace App\Modules\Attendee\Database\Seeders;

use Illuminate\Database\Seeder;
use App\Modules\Attendee\Models\AttendeeSetting;
use App\Modules\Attendee\Models\TicketType;

class AttendeeDatabaseSeeder extends Seeder
{
    public function run()
    {
        // Create default settings
        AttendeeSetting::set('booking_prefix', 'BKG', 'text', 'general');
        AttendeeSetting::set('max_per_order', 10, 'number', 'general');
        AttendeeSetting::set('expiry_hours', 24, 'number', 'general');
        AttendeeSetting::set('cancellation_cutoff', 48, 'number', 'general');
        AttendeeSetting::set('currency', 'USD', 'text', 'payment');
        AttendeeSetting::set('tax_rate', 0, 'number', 'payment');
        AttendeeSetting::set('service_fee', 0, 'number', 'payment');
        AttendeeSetting::set('ticket_prefix', 'TIC', 'text', 'ticket');
        AttendeeSetting::set('qr_size', 200, 'number', 'ticket');
        
        // Create default attendee-facing ticket tiers (addon prices on top of event base price)
        $defaultTiers = [
            [
                'name' => 'VIP',
                'description' => 'Premium seating, priority entry, and exclusive lounge access.',
                'price' => 75.00,
                'quantity_available' => 40,
                'max_per_order' => 4,
                'min_per_order' => 1,
                'status' => 'active',
            ],
            [
                'name' => 'Early Bird',
                'description' => 'Limited discounted tier available until the sale window ends.',
                'price' => 20.00,
                'quantity_available' => 120,
                'max_per_order' => 6,
                'min_per_order' => 1,
                'sale_start_date' => now(),
                'sale_end_date' => now()->addDays(30),
                'status' => 'active',
            ],
            [
                'name' => 'Regular',
                'description' => 'Standard admission with full event access.',
                'price' => 35.00,
                'quantity_available' => 300,
                'max_per_order' => 10,
                'min_per_order' => 1,
                'status' => 'active',
            ],
            [
                'name' => 'Group',
                'description' => 'Best value for teams and families booking together.',
                'price' => 15.00,
                'quantity_available' => 200,
                'max_per_order' => 20,
                'min_per_order' => 4,
                'status' => 'active',
            ],
        ];

        foreach ($defaultTiers as $tier) {
            TicketType::updateOrCreate(
                ['name' => $tier['name']],
                $tier
            );
        }
    }
}
