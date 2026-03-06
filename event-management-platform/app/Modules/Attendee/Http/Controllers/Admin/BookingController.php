<?php

namespace App\Modules\Attendee\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Attendee\Models\Booking;
use App\Modules\Attendee\Models\AttendeeSetting;
use App\Modules\Attendee\Models\TicketType;
use App\Modules\Attendee\Services\WaitlistService;
use App\Modules\Attendee\Exports\BookingsExport;
use App\Modules\Events\Models\Event;
use App\Modules\Registration\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class BookingController extends Controller
{
    public function __construct(
        protected WaitlistService $waitlistService
    ) {
    }

    /**
     * Display a listing of bookings
     */
    public function index(Request $request)
    {
        $query = Booking::with(['event', 'user', 'ticketType']);

        // Apply filters
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('booking_number', 'like', '%' . $request->search . '%')
                    ->orWhereHas('user', function ($uq) use ($request) {
                        $uq->where('first_name', 'like', '%' . $request->search . '%')
                            ->orWhere('last_name', 'like', '%' . $request->search . '%')
                            ->orWhere('email', 'like', '%' . $request->search . '%');
                    });
            });
        }

        if ($request->filled('event_id')) {
            $query->where('event_id', $request->event_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $analyticsQuery = clone $query;

        // Get statistics
        $stats = [
            'total' => (clone $query)->count(),
            'confirmed' => (clone $query)->where('status', 'confirmed')->count(),
            'pending' => (clone $query)->where('status', 'pending')->count(),
            'cancelled' => (clone $query)->where('status', 'cancelled')->count(),
            'revenue' => (clone $query)->where('status', 'confirmed')->sum('final_price'),
        ];

        // Chart data (last 14 days, respecting current filters)
        $trendStart = now()->subDays(13)->startOfDay();
        $trendRows = (clone $analyticsQuery)
            ->whereDate('created_at', '>=', $trendStart->toDateString())
            ->select(
                DB::raw('DATE(created_at) as booking_date'),
                DB::raw('COUNT(*) as bookings_count'),
                DB::raw('SUM(final_price) as revenue_total')
            )
            ->groupBy(DB::raw('DATE(created_at)'))
            ->orderBy(DB::raw('DATE(created_at)'))
            ->get()
            ->keyBy('booking_date');

        $chartLabels = [];
        $chartBookings = [];
        $chartRevenue = [];
        for ($i = 13; $i >= 0; $i--) {
            $day = now()->subDays($i);
            $dayKey = $day->toDateString();
            $row = $trendRows->get($dayKey);

            $chartLabels[] = $day->format('M d');
            $chartBookings[] = (int) ($row->bookings_count ?? 0);
            $chartRevenue[] = round((float) ($row->revenue_total ?? 0), 2);
        }

        $statusCounts = (clone $analyticsQuery)
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $statusOrder = ['confirmed', 'pending', 'cancelled', 'refunded', 'expired'];
        $statusChartLabels = [];
        $statusChartData = [];
        foreach ($statusOrder as $status) {
            $statusChartLabels[] = ucfirst($status);
            $statusChartData[] = (int) ($statusCounts[$status] ?? 0);
        }

        // Paginate results
        $bookings = $query->latest()->paginate(20);

        // Get filter data
        $events = Event::all(['id', 'title']);
        $statuses = ['pending', 'confirmed', 'cancelled', 'refunded', 'expired'];
        $paymentStatuses = ['pending', 'paid', 'failed', 'refunded'];

        return view('attendee::admin.bookings.index', compact(
            'bookings',
            'events',
            'statuses',
            'paymentStatuses',
            'stats',
            'request',
            'chartLabels',
            'chartBookings',
            'chartRevenue',
            'statusChartLabels',
            'statusChartData'
        ));
    }

    /**
     * Show the form for creating a new booking
     */
    public function create()
    {
        $events = Event::where('start_date', '>', now())->get(['id', 'title', 'start_date', 'price']);
        $ticketTypes = TicketType::where('status', 'active')
            ->orderByRaw("
                CASE
                    WHEN name = 'VIP' THEN 1
                    WHEN name = 'Early Bird' THEN 2
                    WHEN name = 'Regular' THEN 3
                    WHEN name = 'Group' THEN 4
                    ELSE 99
                END
            ")
            ->orderBy('name')
            ->get();
        $users = User::orderBy('first_name')->limit(100)->get(['id', 'first_name', 'last_name', 'email']);
        $settings = [
            'tax_rate' => (float) AttendeeSetting::get('tax_rate', 0),
            'service_fee' => (float) AttendeeSetting::get('service_fee', 0),
        ];
        
        return view('attendee::admin.bookings.create', compact('events', 'ticketTypes', 'users', 'settings'));
    }

    /**
     * Store a newly created booking
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'event_id' => 'required|exists:events,id',
            'user_id' => 'required|exists:users,id',
            'ticket_type_id' => 'required|exists:attendee_ticket_types,id',
            'quantity' => 'required|integer|min:1|max:10',
            'payment_method' => 'required|string',
            'special_requests' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        try {
            // Get event + ticket type
            $event = Event::findOrFail($validated['event_id']);
            $ticketType = TicketType::findOrFail($validated['ticket_type_id']);
            $eventBasePrice = (float) ($event->price ?? 0);
            $ticketAddon = (float) ($ticketType->price ?? 0);
            $unitPrice = $eventBasePrice + $ticketAddon;
            
            // Calculate price
            $totalPrice = $unitPrice * $validated['quantity'];
            
            // Create booking
            $booking = Booking::create([
                'event_id' => $validated['event_id'],
                'user_id' => $validated['user_id'],
                'ticket_type_id' => $validated['ticket_type_id'],
                'quantity' => $validated['quantity'],
                'unit_price' => $unitPrice,
                'total_price' => $totalPrice,
                'final_price' => $totalPrice,
                'status' => 'confirmed',
                'payment_status' => 'paid',
                'payment_method' => $validated['payment_method'],
                'booking_date' => now(),
                'special_requests' => $validated['special_requests'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'metadata' => [
                    'event_base_price' => $eventBasePrice,
                    'ticket_addon_price' => $ticketAddon,
                    'source' => 'admin_manual_booking',
                ],
            ]);

            Event::whereKey($validated['event_id'])->increment('current_attendees', (int) $validated['quantity']);

            return redirect()->route('admin.attendee.bookings.show', $booking)
                ->with('success', 'Booking created successfully.');
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to create booking: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Display the specified booking
     */
    public function show(Booking $booking)
    {
        $booking->load(['event', 'user', 'ticketType', 'tickets', 'payment', 'history.user']);
        
        return view('attendee::admin.bookings.show', compact('booking'));
    }

    /**
     * Show the form for editing the specified booking
     */
    public function edit(Booking $booking)
    {
        $events = Event::all(['id', 'title']);
        $ticketTypes = TicketType::all();
        $statuses = ['pending', 'confirmed', 'cancelled', 'refunded', 'expired'];
        
        return view('attendee::admin.bookings.edit', compact('booking', 'events', 'ticketTypes', 'statuses'));
    }

    /**
     * Update the specified booking
     */
    public function update(Request $request, Booking $booking)
    {
        $validated = $request->validate([
            'status' => 'required|in:pending,confirmed,cancelled,refunded,expired',
            'payment_status' => 'nullable|in:pending,paid,failed,refunded',
            'notes' => 'nullable|string',
        ]);

        $oldStatus = (string) $booking->status;
        $newStatus = (string) $validated['status'];
        $booking->update([
            'status' => $newStatus,
            'payment_status' => $validated['payment_status'] ?? $booking->payment_status,
            'notes' => $validated['notes'] ?? $booking->notes,
        ]);

        $wasCounted = in_array($oldStatus, ['pending', 'confirmed'], true);
        $isCounted = in_array($newStatus, ['pending', 'confirmed'], true);
        $qty = (int) $booking->quantity;

        if ($wasCounted && !$isCounted) {
            Event::whereKey($booking->event_id)->decrement('current_attendees', $qty);
            $event = Event::find($booking->event_id);
            if ($event) {
                $this->waitlistService->promoteNextUsers($event);
            }
        } elseif (!$wasCounted && $isCounted) {
            Event::whereKey($booking->event_id)->increment('current_attendees', $qty);
        }

        return redirect()->route('admin.attendee.bookings.show', $booking)
            ->with('success', 'Booking updated successfully.');
    }

    /**
     * Remove the specified booking
     */
    public function destroy(Booking $booking)
    {
        if (in_array((string) $booking->status, ['pending', 'confirmed'], true)) {
            Event::whereKey($booking->event_id)->decrement('current_attendees', (int) $booking->quantity);
            $event = Event::find($booking->event_id);
            if ($event) {
                $this->waitlistService->promoteNextUsers($event);
            }
        }

        $booking->delete();
        
        return redirect()->route('admin.attendee.bookings.index')
            ->with('success', 'Booking deleted successfully.');
    }

    /**
     * Export bookings to Excel
     */
    public function export(Request $request)
    {
        return Excel::download(
            new BookingsExport($request->all()),
            'bookings-' . date('Y-m-d') . '.xlsx'
        );
    }

    /**
     * Check-in a booking
     */
    public function checkIn(Request $request, Booking $booking)
    {
        if ($booking->checked_in_at) {
            return response()->json([
                'success' => false,
                'message' => 'Already checked in at ' . $booking->checked_in_at->format('Y-m-d H:i')
            ], 422);
        }

        $booking->update([
            'checked_in_at' => now(),
            'checked_in_by' => auth()->id()
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Check-in successful.'
        ]);
    }

    /**
     * Confirm a pending booking
     */
    public function confirm(Request $request, Booking $booking)
    {
        if (!in_array($booking->status, ['pending', 'confirmed'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Only pending bookings can be confirmed.'
            ], 422);
        }

        $booking->update(['status' => 'confirmed']);

        return response()->json([
            'success' => true,
            'message' => 'Booking confirmed successfully.'
        ]);
    }

    /**
     * Cancel a booking
     */
    public function cancel(Request $request, Booking $booking)
    {
        if (!in_array($booking->status, ['pending', 'confirmed'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Only pending or confirmed bookings can be cancelled.'
            ], 422);
        }

        Event::whereKey($booking->event_id)->decrement('current_attendees', (int) $booking->quantity);
        $booking->update(['status' => 'cancelled']);

        $event = Event::find($booking->event_id);
        if ($event) {
            $this->waitlistService->promoteNextUsers($event);
        }

        return response()->json([
            'success' => true,
            'message' => 'Booking cancelled successfully.'
        ]);
    }

    /**
     * Bulk actions on bookings
     */
    public function bulkAction(Request $request)
    {
        $request->validate([
            'action' => 'required|in:export,checkin,cancel,delete',
            'booking_ids' => 'required|array',
            'booking_ids.*' => 'exists:attendee_bookings,id'
        ]);

        switch ($request->action) {
            case 'export':
                return $this->export($request);
                
            case 'checkin':
                $count = Booking::whereIn('id', $request->booking_ids)
                    ->whereNull('checked_in_at')
                    ->update([
                        'checked_in_at' => now(),
                        'checked_in_by' => auth()->id()
                    ]);
                return response()->json([
                    'success' => true,
                    'message' => "{$count} attendees checked in successfully."
                ]);
                
            case 'cancel':
                $bookingsToCancel = Booking::whereIn('id', $request->booking_ids)
                    ->whereIn('status', ['pending', 'confirmed'])
                    ->get(['id', 'event_id', 'quantity']);

                $count = $bookingsToCancel->count();

                foreach ($bookingsToCancel as $booking) {
                    Event::whereKey($booking->event_id)->decrement('current_attendees', (int) $booking->quantity);
                }

                Booking::whereIn('id', $bookingsToCancel->pluck('id'))
                    ->update(['status' => 'cancelled']);

                return response()->json([
                    'success' => true,
                    'message' => "{$count} bookings cancelled successfully."
                ]);
                
            case 'delete':
                $count = Booking::whereIn('id', $request->booking_ids)->delete();
                return response()->json([
                    'success' => true,
                    'message' => "{$count} bookings deleted successfully."
                ]);
        }
    }
}
