<?php

namespace App\Modules\Attendee\Services;

use App\Modules\Attendee\Models\AttendeeSetting;
use App\Modules\Attendee\Models\Booking;
use App\Modules\Attendee\Models\Ticket;
use App\Modules\Attendee\Models\TicketType;
use App\Modules\Attendee\Models\Waitlist;
use App\Modules\Events\Models\Event;
use App\Modules\Registration\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WaitlistService
{
    public function addOrGet(Event $event, int $userId, int $ticketTypeId, int $quantity): array
    {
        $existing = Waitlist::where('event_id', $event->id)
            ->where('user_id', $userId)
            ->where('status', 'waiting')
            ->first();

        if ($existing) {
            return ['entry' => $existing, 'already_exists' => true];
        }

        $lastPosition = (int) (Waitlist::where('event_id', $event->id)
            ->where('status', 'waiting')
            ->max('position') ?? 0);

        $entry = Waitlist::create([
            'event_id' => $event->id,
            'user_id' => $userId,
            'ticket_type_id' => $ticketTypeId,
            'quantity' => $quantity,
            'position' => $lastPosition + 1,
            'status' => 'waiting',
        ]);

        return ['entry' => $entry, 'already_exists' => false];
    }

    public function promoteNextUsers(Event $event): int
    {
        if (!$event->max_attendees) {
            return 0;
        }

        $promoted = 0;

        DB::transaction(function () use ($event, &$promoted) {
            $event->refresh();
            $available = max(0, (int) $event->max_attendees - (int) $event->current_attendees);
            if ($available <= 0) {
                return;
            }

            $waitingEntries = Waitlist::where('event_id', $event->id)
                ->where('status', 'waiting')
                ->orderBy('position')
                ->orderBy('id')
                ->get();

            foreach ($waitingEntries as $entry) {
                $needed = (int) $entry->quantity;
                if ($needed <= 0) {
                    $entry->update(['status' => 'skipped']);
                    continue;
                }

                // FIFO rule: first waiting entry gets the next available slot(s).
                if ($needed > $available) {
                    break;
                }

                $ticketType = TicketType::find($entry->ticket_type_id);
                $addonPrice = (float) ($ticketType?->price ?? 0);
                $eventBasePrice = (float) ($event->price ?? 0);
                $unitPrice = $eventBasePrice + $addonPrice;
                $subtotal = $unitPrice * $needed;

                $taxRate = (float) AttendeeSetting::get('tax_rate', 10);
                $serviceFeePerTicket = (float) AttendeeSetting::get('service_fee', 2.50);
                $tax = $subtotal * ($taxRate / 100);
                $fee = $needed * $serviceFeePerTicket;
                $total = max(0, $subtotal + $tax + $fee);

                $booking = Booking::create([
                    'booking_number' => 'BKG' . now()->format('Ymd') . strtoupper(Str::random(6)),
                    'event_id' => $event->id,
                    'user_id' => $entry->user_id,
                    'ticket_type_id' => $entry->ticket_type_id,
                    'quantity' => $needed,
                    'unit_price' => $unitPrice,
                    'total_price' => $subtotal,
                    'discount_amount' => 0,
                    'tax_amount' => $tax,
                    'fee_amount' => $fee,
                    'final_price' => $total,
                    'status' => 'confirmed',
                    'payment_status' => 'paid',
                    'payment_method' => 'waitlist-auto',
                    'booking_date' => now(),
                    'expiry_date' => now()->addHours(2),
                    'metadata' => [
                        'source' => 'waitlist_auto_promotion',
                        'waitlist_id' => $entry->id,
                        'event_base_price' => $eventBasePrice,
                        'ticket_addon_price' => $addonPrice,
                    ],
                ]);

                $user = User::find($entry->user_id);
                $attendeeName = trim((string) (($user?->first_name ?? '') . ' ' . ($user?->last_name ?? '')));
                if ($attendeeName === '') {
                    $attendeeName = (string) ($user?->name ?? $user?->email ?? 'Attendee');
                }

                for ($i = 0; $i < $needed; $i++) {
                    Ticket::create([
                        'booking_id' => $booking->id,
                        'attendee_name' => $attendeeName,
                        'attendee_email' => (string) ($user?->email ?? ''),
                        'attendee_phone' => $user?->phone,
                        'status' => 'active',
                        'metadata' => ['source' => 'waitlist_auto_promotion'],
                    ]);
                }

                $event->increment('current_attendees', $needed);
                $entry->update([
                    'status' => 'converted',
                    'notified_at' => now(),
                ]);

                $available -= $needed;
                $promoted++;
            }

            $this->reorderPositions($event->id);
        });

        return $promoted;
    }

    public function reorderPositions(int $eventId): void
    {
        $waiting = Waitlist::where('event_id', $eventId)
            ->where('status', 'waiting')
            ->orderBy('position')
            ->orderBy('id')
            ->get();

        $position = 1;
        foreach ($waiting as $entry) {
            if ((int) $entry->position !== $position) {
                $entry->update(['position' => $position]);
            }
            $position++;
        }
    }
}

