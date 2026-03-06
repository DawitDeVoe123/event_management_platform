<?php

namespace App\Modules\Events\Http\Controllers\Admin;

use App\Modules\Core\Base\BaseController;
use App\Modules\Attendee\Models\Booking;
use App\Modules\Attendee\Models\Waitlist;
use App\Modules\Attendee\Services\WaitlistService;
use App\Modules\Events\Models\Event;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;

class BookingManagementController extends BaseController
{
    public function __construct(
        protected WaitlistService $waitlistService
    ) {
    }

    protected function canAccessBookingAction(string $permission): void
    {
        $user = auth()->user();

        if ($user && $user->hasAnyRole(['admin', 'super-admin', 'superadmin'])) {
            return;
        }

        if ($user && $user->can($permission)) {
            return;
        }

        abort(403, 'This action is unauthorized.');
    }

    /**
     * Display all bookings.
     */
    public function index(Request $request): View
    {
        $this->canAccessBookingAction('manage all bookings');

        $query = Booking::with(['event', 'user']);

        // Apply filters
        if ($request->status) {
            $query->where('status', $request->status);
        }

        if ($request->event_id) {
            $query->where('event_id', $request->event_id);
        }

        if ($request->user_id) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->payment_status) {
            $query->where('payment_status', $request->payment_status);
        }

        if ($request->date_from) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->date_to) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $analyticsQuery = clone $query;

        $bookings = $query->orderBy('created_at', 'desc')
            ->paginate(15)
            ->withQueryString();

        // Get stats
        $stats = [
            'total_bookings' => Booking::count(),
            'confirmed_bookings' => Booking::where('status', 'confirmed')->count(),
            'pending_bookings' => Booking::where('status', 'pending')->count(),
            'cancelled_bookings' => Booking::where('status', 'cancelled')->count(),
            'total_revenue' => Booking::where('status', 'confirmed')->sum('final_price'),
        ];

        // Avoid relying on Event::bookings relation because this project uses attendee bookings.
        $events = Event::orderBy('title')->get(['id', 'title']);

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

        $statusOrder = ['confirmed', 'pending', 'completed', 'cancelled', 'refunded'];
        $statusChartLabels = [];
        $statusChartData = [];
        foreach ($statusOrder as $status) {
            $statusChartLabels[] = ucfirst($status);
            $statusChartData[] = (int) ($statusCounts[$status] ?? 0);
        }

        return view('events::admin.bookings.index', compact(
            'bookings',
            'stats',
            'events',
            'chartLabels',
            'chartBookings',
            'chartRevenue',
            'statusChartLabels',
            'statusChartData'
        ));
    }

    /**
     * Show booking details.
     */
    public function show(Booking $booking): View
    {
        $this->canAccessBookingAction('manage all bookings');

        $booking->load(['event', 'user', 'event.category', 'tickets']);

        return view('events::admin.bookings.show', compact('booking'));
    }

    /**
     * Update booking status.
     */
    public function updateStatus(Request $request, Booking $booking): \Illuminate\Http\RedirectResponse
    {
        $this->canAccessBookingAction('manage all bookings');

        $request->validate([
            'status' => 'required|in:confirmed,cancelled,refunded,completed',
            'notes' => 'nullable|string|max:500',
        ]);

        $oldStatus = $booking->status;
        $newStatus = $request->status;

        DB::transaction(function () use ($booking, $newStatus, $oldStatus, $request) {
            $booking->update([
                'status' => $newStatus,
                'notes' => $request->notes,
            ]);

            // Update event attendee count if booking is cancelled
            if ($newStatus === 'cancelled' && $oldStatus === 'confirmed') {
                $booking->event->decrement('current_attendees', $booking->quantity);
                $this->waitlistService->promoteNextUsers($booking->event);
            }

            // Process refund if needed
            if ($newStatus === 'refunded' && $booking->final_price > 0) {
                // Process refund logic here (external gateway, notifications, etc.)
            }

            // Send notification to user
            // $booking->user->notify(new BookingStatusUpdatedNotification($booking, $oldStatus, $newStatus));
        });

        return back()->with('success', 'Booking status updated successfully');
    }

    /**
     * Export bookings.
     */
    public function export(Request $request)
    {
        $this->canAccessBookingAction('export bookings');

        $query = Booking::with(['event', 'user']);

        // Apply same filters as index
        if ($request->status) {
            $query->where('status', $request->status);
        }

        if ($request->date_from) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->date_to) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $bookings = $query->get();

        $headers = [
            'Booking ID', 'Event', 'Customer', 'Email', 'Tickets', 
            'Amount', 'Status', 'Booking Date', 'Check-in Status'
        ];

        $data = $bookings->map(function ($booking) {
            return [
                $booking->booking_number,
                $booking->event?->title ?? 'N/A',
                trim(($booking->user->first_name ?? '') . ' ' . ($booking->user->last_name ?? '')) ?: ($booking->user->name ?? 'N/A'),
                $booking->user?->email ?? 'N/A',
                $booking->quantity,
                $booking->final_price,
                $booking->status,
                $booking->created_at->format('Y-m-d H:i'),
                $booking->checked_in_at ? 'Checked In' : 'Not Checked In',
            ];
        });

        return response()->streamDownload(function () use ($headers, $data) {
            $output = fopen('php://output', 'w');
            fputcsv($output, $headers);
            foreach ($data as $row) {
                fputcsv($output, $row);
            }
            fclose($output);
        }, 'bookings_export_' . now()->format('Y-m-d') . '.csv');
    }

    /**
     * Check-in attendee.
     */
    public function checkIn(Request $request, Booking $booking): \Illuminate\Http\JsonResponse
    {
        $this->canAccessBookingAction('check-in attendees');

        if ($booking->checked_in_at) {
            return response()->json([
                'success' => false,
                'message' => 'Attendee already checked in'
            ], 400);
        }

        $booking->update([
            'checked_in_at' => now(),
            'checked_in_by' => auth()->id(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Check-in successful',
            'checked_in_at' => $booking->checked_in_at->format('H:i:s')
        ]);
    }

    /**
     * Bulk check-in.
     */
    public function bulkCheckIn(Request $request): \Illuminate\Http\RedirectResponse
    {
        $this->canAccessBookingAction('check-in attendees');

        $request->validate([
            'booking_ids' => 'required|array',
            'booking_ids.*' => 'exists:attendee_bookings,id',
        ]);

        $count = Booking::whereIn('id', $request->booking_ids)
            ->whereNull('checked_in_at')
            ->update([
                'checked_in_at' => now(),
                'checked_in_by' => auth()->id(),
            ]);

        return back()->with('success', "{$count} attendees checked in successfully");
    }

    /**
     * Show booking analytics.
     */
    public function analytics(Request $request): View
    {
        $this->canAccessBookingAction('view analytics');

        $startDate = $request->get('start_date', now()->startOfMonth());
        $endDate = $request->get('end_date', now()->endOfMonth());

        // Daily bookings for chart
        $dailyBookings = Booking::whereBetween('created_at', [$startDate, $endDate])
            ->select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('COUNT(*) as total'),
                DB::raw('SUM(final_price) as revenue')
            )
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        // Top events by bookings
        $topEvents = Booking::whereBetween('created_at', [$startDate, $endDate])
            ->select(
                'event_id',
                DB::raw('COUNT(*) as total_bookings'),
                DB::raw('SUM(final_price) as total_revenue')
            )
            ->with('event:id,title')
            ->groupBy('event_id')
            ->orderBy('total_bookings', 'desc')
            ->limit(10)
            ->get();

        // Booking status breakdown
        $statusBreakdown = Booking::whereBetween('created_at', [$startDate, $endDate])
            ->select('status', DB::raw('COUNT(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status');

        // Summary stats
        $summary = [
            'total_bookings' => Booking::whereBetween('created_at', [$startDate, $endDate])->count(),
            'total_revenue' => Booking::whereBetween('created_at', [$startDate, $endDate])->sum('final_price'),
            'avg_booking_value' => Booking::whereBetween('created_at', [$startDate, $endDate])->avg('final_price'),
            'conversion_rate' => 75.5, // You'd calculate this properly
        ];

        return view('events::admin.bookings.analytics', compact(
            'dailyBookings',
            'topEvents',
            'statusBreakdown',
            'summary',
            'startDate',
            'endDate'
        ));
    }

    /**
     * Display waitlist entries.
     */
    public function waitlist(Request $request): View
    {
        $this->canAccessBookingAction('manage all bookings');

        $query = Waitlist::with(['event', 'user', 'ticketType']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('event_id')) {
            $query->where('event_id', $request->event_id);
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->whereHas('user', function ($uq) use ($search) {
                    $uq->where('first_name', 'like', '%' . $search . '%')
                        ->orWhere('last_name', 'like', '%' . $search . '%')
                        ->orWhere('email', 'like', '%' . $search . '%');
                })->orWhereHas('event', function ($eq) use ($search) {
                    $eq->where('title', 'like', '%' . $search . '%');
                });
            });
        }

        $entries = $query->orderBy('event_id')
            ->orderBy('position')
            ->paginate(20)
            ->withQueryString();

        $stats = [
            'total' => Waitlist::count(),
            'waiting' => Waitlist::where('status', 'waiting')->count(),
            'converted' => Waitlist::where('status', 'converted')->count(),
            'other' => Waitlist::whereNotIn('status', ['waiting', 'converted'])->count(),
        ];

        $events = Event::orderBy('title')->get(['id', 'title']);

        return view('events::admin.bookings.waitlist', compact('entries', 'stats', 'events'));
    }
}
