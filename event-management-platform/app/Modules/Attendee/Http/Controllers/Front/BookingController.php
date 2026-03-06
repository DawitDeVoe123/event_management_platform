<?php

namespace App\Modules\Attendee\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Modules\Attendee\Models\Booking;
use App\Modules\Attendee\Models\Ticket;
use App\Modules\Attendee\Models\TicketType;
use App\Modules\Attendee\Services\WaitlistService;
use App\Modules\Events\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class BookingController extends Controller
{
    public function __construct(
        protected WaitlistService $waitlistService
    ) {
    }

    public function create($eventId)
    {
        $event = Event::findOrFail($eventId);
        $ticketTypesQuery = TicketType::where('status', 'active');

        // Some databases don't have attendee_ticket_types.event_id yet.
        if (Schema::hasColumn('attendee_ticket_types', 'event_id')) {
            $ticketTypesQuery->where('event_id', $event->id);
        }

        $preferredNames = ['VIP', 'Early Bird', 'Regular', 'Group'];
        $preferredQuery = (clone $ticketTypesQuery)
            ->whereIn('name', $preferredNames)
            ->orderByRaw("
                CASE
                    WHEN name = 'VIP' THEN 1
                    WHEN name = 'Early Bird' THEN 2
                    WHEN name = 'Regular' THEN 3
                    WHEN name = 'Group' THEN 4
                    ELSE 99
                END
            ");

        $ticketTypes = $preferredQuery->exists()
            ? $preferredQuery->get()
            : $ticketTypesQuery->orderBy('name')->get();

        $settings = [
            'tax_rate' => 10,
            'service_fee' => 2.50
        ];

        return view('attendee::front.bookings.create', compact('event', 'ticketTypes', 'settings'));
    }

    public function store(Request $request, $eventId)
    {
        if (!auth()->check()) {
            return redirect()->route('login')->with('error', 'Please login to book an event.');
        }

        $request->validate([
            'ticket_type_id' => 'required|exists:attendee_ticket_types,id',
            'quantity' => 'required|integer|min:1|max:10',
            'payment_method' => 'required|string',
            'special_requests' => 'nullable|string',
            'terms_accepted' => 'required|accepted'
        ]);

        $event = Event::findOrFail($eventId);
        $ticketType = TicketType::findOrFail($request->ticket_type_id);
        $quantity = (int) $request->quantity;

        if ($event->max_attendees) {
            $availableSpots = max(0, (int) $event->max_attendees - (int) $event->current_attendees);
            if ($availableSpots < $quantity) {
                $result = $this->waitlistService->addOrGet($event, (int) auth()->id(), (int) $ticketType->id, $quantity);
                $entry = $result['entry'];

                if ($result['already_exists']) {
                    return redirect()->route('events.show', $event)
                        ->with('info', 'This event is full. You are already on the waitlist at position #' . $entry->position . '.');
                }

                return redirect()->route('events.show', $event)
                    ->with('success', 'This event is full. You have been added to the waitlist at position #' . $entry->position . '.');
            }
        }

        $eventBasePrice = (float) ($event->price ?? 0);
        $ticketAddon = (float) ($ticketType->price ?? 0);
        $unitPrice = $eventBasePrice + $ticketAddon;
        $subtotal = $unitPrice * $quantity;
        $discount = strtoupper(trim((string) $request->discount_code)) === 'SAVE10' ? $subtotal * 0.10 : 0;
        $taxRate = 10;
        $serviceFeePerTicket = 2.50;
        $tax = ($subtotal - $discount) * ($taxRate / 100);
        $fee = $quantity * $serviceFeePerTicket;
        $total = max(0, ($subtotal - $discount) + $tax + $fee);

        $booking = Booking::create([
            'booking_number' => 'BKG' . now()->format('Ymd') . strtoupper(Str::random(6)),
            'event_id' => $event->id,
            'user_id' => auth()->id(),
            'ticket_type_id' => $ticketType->id,
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'total_price' => $subtotal,
            'discount_amount' => $discount,
            'tax_amount' => $tax,
            'fee_amount' => $fee,
            'final_price' => $total,
            'status' => 'confirmed',
            'payment_status' => 'paid',
            'payment_method' => $request->payment_method,
            'booking_date' => now(),
            'expiry_date' => now()->addHours(2),
            'special_requests' => $request->special_requests,
            'metadata' => [
                'source' => 'frontend_booking_form',
                'ip' => $request->ip(),
                'event_base_price' => $eventBasePrice,
                'ticket_addon_price' => $ticketAddon,
            ],
        ]);

        $user = auth()->user();
        $attendeeName = trim((string) (($user?->first_name ?? '') . ' ' . ($user?->last_name ?? '')));
        if ($attendeeName === '') {
            $attendeeName = (string) ($user?->name ?? $user?->email ?? 'Attendee');
        }

        for ($i = 0; $i < $quantity; $i++) {
            Ticket::create([
                'booking_id' => $booking->id,
                'attendee_name' => $attendeeName,
                'attendee_email' => (string) ($user?->email ?? ''),
                'attendee_phone' => $user?->phone,
                'status' => 'active',
                'metadata' => [
                    'source' => 'frontend_booking_form',
                ],
            ]);
        }

        $event->increment('current_attendees', $quantity);

        return redirect()->route('attendee.front.bookings.success', ['booking' => $booking->id])
            ->with('success', 'Booking created successfully!');
    }

    public function success($bookingId)
    {
        $booking = $bookingId instanceof Booking
            ? $bookingId->load(['event', 'ticketType', 'tickets'])
            : Booking::with(['event', 'ticketType', 'tickets'])->findOrFail($bookingId);

        if ($booking->user_id !== auth()->id() && !(auth()->user()?->hasRole('admin') || auth()->user()?->hasRole('super-admin'))) {
            abort(403, 'Unauthorized access to this booking.');
        }

        return view('attendee::front.bookings.success', compact('booking'));
    }

    public function downloadSuccessPdf($bookingId)
    {
        $booking = $bookingId instanceof Booking
            ? $bookingId->load(['event', 'ticketType', 'tickets'])
            : Booking::with(['event', 'ticketType', 'tickets'])->findOrFail($bookingId);

        if ($booking->user_id !== auth()->id() && !(auth()->user()?->hasRole('admin') || auth()->user()?->hasRole('super-admin'))) {
            abort(403, 'Unauthorized access to this booking.');
        }

        $eventDate = $booking->event?->start_date
            ? $booking->event->start_date->format('F d, Y - h:i A')
            : 'N/A';

        $lines = [
            'Booking Number: ' . ($booking->booking_number ?? 'N/A'),
            'Event: ' . ($booking->event?->title ?? 'N/A'),
            'Event Date: ' . $eventDate,
            'Venue: ' . ($booking->event?->venue ?? 'N/A'),
            'Ticket Type: ' . ($booking->ticketType?->name ?? 'N/A'),
            'Quantity: ' . ((int) $booking->quantity),
            'Total Paid: $' . number_format((float) $booking->final_price, 2),
            'Payment Method: ' . strtoupper((string) ($booking->payment_method ?? 'N/A')),
            'Ticket Number: ' . ((string) ($booking->tickets->first()?->ticket_number ?? 'N/A')),
            'QR Code Token: ' . ((string) ($booking->tickets->first()?->qr_code ?? 'N/A')),
            'Generated At: ' . now()->format('F d, Y - h:i A'),
        ];

        $pdfContent = $this->buildSimplePdf('Booking Confirmation', $lines);
        $safeBookingNumber = preg_replace('/[^A-Za-z0-9\-_]/', '-', (string) $booking->booking_number);
        $fileName = 'booking-' . ($safeBookingNumber ?: $booking->id) . '.pdf';

        return response($pdfContent, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
            'Content-Length' => strlen($pdfContent),
            'Cache-Control' => 'private, max-age=0, must-revalidate',
        ]);
    }

    public function show($bookingId)
    {
        $booking = $bookingId instanceof Booking
            ? $bookingId->load(['event', 'ticketType', 'tickets', 'payment', 'history'])
            : Booking::with(['event', 'ticketType', 'tickets', 'payment', 'history'])->findOrFail($bookingId);

        if ($booking->user_id !== auth()->id() && !(auth()->user()?->hasRole('admin') || auth()->user()?->hasRole('super-admin'))) {
            abort(403, 'Unauthorized access to this booking.');
        }

        return view('attendee::front.bookings.show', compact('booking'));
    }

    public function cancel($bookingId)
    {
        $booking = $bookingId instanceof Booking
            ? $bookingId
            : Booking::findOrFail($bookingId);

        if ($booking->user_id !== auth()->id() && !(auth()->user()?->hasRole('admin') || auth()->user()?->hasRole('super-admin'))) {
            abort(403, 'Unauthorized access to this booking.');
        }

        $wasCounted = in_array((string) $booking->status, ['pending', 'confirmed'], true);
        $booking->update(['status' => 'cancelled']);

        if ($wasCounted) {
            Event::whereKey($booking->event_id)->decrement('current_attendees', (int) $booking->quantity);
            $event = Event::find($booking->event_id);
            if ($event) {
                $this->waitlistService->promoteNextUsers($event);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Booking cancelled successfully'
        ]);
    }

    public function validateDiscount(Request $request)
    {
        $request->validate([
            'code' => 'required|string',
            'ticket_type_id' => 'required|integer',
            'quantity' => 'required|integer',
            'subtotal' => 'required|numeric'
        ]);

        if ($request->code === 'SAVE10') {
            return response()->json([
                'valid' => true,
                'amount' => $request->subtotal * 0.1,
                'message' => '10% discount applied'
            ]);
        }

        return response()->json([
            'valid' => false,
            'message' => 'Invalid discount code'
        ]);
    }

    private function buildSimplePdf(string $title, array $lines): string
    {
        $stream = "BT\n";
        $stream .= "/F1 18 Tf\n";
        $stream .= "50 810 Td\n";
        $stream .= "(" . $this->escapePdfText($title) . ") Tj\n";
        $stream .= "/F1 12 Tf\n";
        $stream .= "0 -30 Td\n";

        foreach ($lines as $index => $line) {
            if ($index > 0) {
                $stream .= "0 -18 Td\n";
            }
            $stream .= "(" . $this->escapePdfText((string) $line) . ") Tj\n";
        }

        $stream .= "ET";

        $objects = [
            1 => "<< /Type /Catalog /Pages 2 0 R >>",
            2 => "<< /Type /Pages /Count 1 /Kids [3 0 R] >>",
            3 => "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>",
            4 => "<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "\nendstream",
            5 => "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        $count = count($objects);

        for ($i = 1; $i <= $count; $i++) {
            $offsets[$i] = strlen($pdf);
            $pdf .= $i . " 0 obj\n" . $objects[$i] . "\nendobj\n";
        }

        $xrefPosition = strlen($pdf);
        $pdf .= "xref\n";
        $pdf .= "0 " . ($count + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";

        for ($i = 1; $i <= $count; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n";
        $pdf .= "<< /Size " . ($count + 1) . " /Root 1 0 R >>\n";
        $pdf .= "startxref\n";
        $pdf .= $xrefPosition . "\n";
        $pdf .= "%%EOF";

        return $pdf;
    }

    private function escapePdfText(string $text): string
    {
        $text = str_replace(["\\", "(", ")"], ["\\\\", "\\(", "\\)"], $text);
        return preg_replace('/[\x00-\x1F\x7F]/', ' ', $text) ?? '';
    }
}
