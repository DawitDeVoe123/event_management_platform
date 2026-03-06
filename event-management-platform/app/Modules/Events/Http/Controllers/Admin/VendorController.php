<?php

namespace App\Modules\Events\Http\Controllers\Admin;

use App\Modules\Core\Base\BaseController;
use App\Modules\Registration\Models\User;
use App\Modules\Events\Models\Event;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\Log;

class VendorController extends BaseController
{
    /**
     * Display list of vendors.
     */
    public function index(Request $request): View
    {
        abort_unless(auth()->check() && auth()->user()->can('approve creators'), 403);

        $statsQuery = User::query()
            ->where('user_type', 'event_creator')
            ->when($request->search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($request->status, function ($query, $status) {
                if ($status === 'active') {
                    $query->where('is_active', true)->where('is_approved', true);
                } elseif ($status === 'pending') {
                    $query->where('is_approved', false);
                } elseif ($status === 'suspended') {
                    $query->where('is_active', false);
                }
            });

        $stats = [
            'total' => (clone $statsQuery)->count(),
            'active' => (clone $statsQuery)->where('is_active', true)->where('is_approved', true)->count(),
            'pending' => (clone $statsQuery)->where('is_active', true)->where('is_approved', false)->count(),
            'suspended' => (clone $statsQuery)->where('is_active', false)->count(),
        ];

        $vendors = User::where('user_type', 'event_creator')
            ->withCount(['createdEvents as events_count' => function ($query) {
                $query->withTrashed();
            }])
            ->withCount(['createdEvents as published_events_count' => function ($query) {
                $query->where('status', 'published');
            }])
            ->when($request->search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('first_name', 'like', "%{$search}%")
                      ->orWhere('last_name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($request->status, function ($query, $status) {
                if ($status === 'active') {
                    $query->where('is_active', true)->where('is_approved', true);
                } elseif ($status === 'pending') {
                    $query->where('is_approved', false);
                } elseif ($status === 'suspended') {
                    $query->where('is_active', false);
                }
            })
            ->when($request->sort_by, function ($query, $sortBy) {
                if ($sortBy === 'name') {
                    $query->orderBy('first_name')->orderBy('last_name');
                } elseif ($sortBy === 'events_count') {
                    $query->orderByDesc('events_count');
                } else {
                    $query->latest();
                }
            }, function ($query) {
                $query->latest();
            })
            ->paginate(15);

        return view('events::admin.vendors.index', compact('vendors', 'stats'));
    }

    /**
     * Show vendor details.
     */
    public function show(User $vendor): View
    {
        abort_unless(auth()->check() && auth()->user()->can('approve creators'), 403);

        if ($vendor->user_type !== 'event_creator') {
            abort(404);
        }

        $vendor->loadCount(['createdEvents as events_count', 'createdEvents as total_revenue' => function ($query) {
            $query->select(\DB::raw('SUM(price * current_attendees)'));
        }]);

        $recentEvents = $vendor->createdEvents()
            ->with(['category'])
            ->latest()
            ->limit(5)
            ->get();

        $bookingsCount = \DB::table('attendee_bookings')
            ->join('events', 'attendee_bookings.event_id', '=', 'events.id')
            ->where('events.user_id', $vendor->id)
            ->count();

        $stats = [
            'total_events' => $vendor->events_count,
            'published_events' => $vendor->createdEvents()->where('status', 'published')->count(),
            'total_bookings' => $bookingsCount,
            'total_revenue' => $vendor->total_revenue ?? 0,
            // The events table in this project has no "rating" column.
            'avg_rating' => 0,
        ];

        return view('events::admin.vendors.show', compact('vendor', 'recentEvents', 'stats'));
    }

    /**
     * Approve vendor.
     */
    public function approve(User $vendor): \Illuminate\Http\RedirectResponse
    {
        abort_unless(auth()->check() && auth()->user()->can('approve creators'), 403);

        if ($vendor->user_type !== 'event_creator') {
            return back()->with('error', 'User is not an event creator');
        }

        $vendor->update([
            'is_approved' => true,
            'approved_at' => now(),
            'approved_by' => auth()->id(),
            'is_active' => true,
        ]);

        try {
            $vendor->assignRole('event-creator');
        } catch (\Exception $e) {
            try {
                $vendor->assignRole('event_creator');
            } catch (\Exception $fallbackError) {
                Log::warning('Creator role assignment failed in VendorController@approve', [
                    'user_id' => $vendor->id,
                    'error' => $fallbackError->getMessage(),
                ]);
            }
        }

        // Send notification to vendor
        // $vendor->notify(new VendorApprovedNotification());

        return back()->with('success', 'Event creator approved successfully');
    }

    /**
     * Reject vendor application.
     */
    public function reject(Request $request, User $vendor): \Illuminate\Http\RedirectResponse
    {
        abort_unless(
            auth()->check() &&
            (auth()->user()->can('reject creators') || auth()->user()->can('approve creators')),
            403
        );

        if ($vendor->user_type !== 'event_creator') {
            return back()->with('error', 'User is not an event creator');
        }

        $vendor->update([
            'is_approved' => false,
            'approved_at' => null,
            'approved_by' => null,
            'is_active' => false,
            'suspended_at' => now(),
            'suspended_by' => auth()->id(),
            'suspension_reason' => $request->input('reason', 'Rejected by admin'),
        ]);

        return back()->with('success', 'Event creator rejected successfully');
    }

    /**
     * Suspend vendor.
     */
    public function suspend(Request $request, User $vendor): \Illuminate\Http\RedirectResponse
    {
        abort_unless(
            auth()->check() &&
            (auth()->user()->can('reject creators') || auth()->user()->can('approve creators')),
            403
        );

        $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        $vendor->update([
            'is_active' => false,
            'suspended_at' => now(),
            'suspended_by' => auth()->id(),
            'suspension_reason' => $request->reason,
        ]);

        // Cancel all upcoming events?
        if ($request->boolean('cancel_events')) {
            $vendor->createdEvents()
                ->where('start_date', '>', now())
                ->where('status', 'published')
                ->update(['status' => 'cancelled']);
        }

        // Send notification to vendor
        // $vendor->notify(new VendorSuspendedNotification($request->reason));

        return back()->with('success', 'Vendor suspended successfully');
    }

    /**
     * Reactivate vendor.
     */
    public function reactivate(User $vendor): \Illuminate\Http\RedirectResponse
    {
        abort_unless(auth()->check() && auth()->user()->can('approve creators'), 403);

        $vendor->update([
            'is_active' => true,
            'suspended_at' => null,
            'suspended_by' => null,
            'suspension_reason' => null,
        ]);

        return back()->with('success', 'Vendor reactivated successfully');
    }

    /**
     * Show vendor events.
     */
    public function events(User $vendor, Request $request): View
    {
        abort_unless(auth()->check() && auth()->user()->can('approve creators'), 403);

        $events = $vendor->createdEvents()
            ->with(['category'])
            ->when($request->status, function ($query, $status) {
                $query->where('status', $status);
            })
            ->orderBy($request->sort_by ?? 'created_at', $request->sort_order ?? 'desc')
            ->paginate(15);

        return view('events::admin.vendors.events', compact('vendor', 'events'));
    }

    /**
     * Show vendor earnings report.
     */
    public function earnings(User $vendor, Request $request): View
    {
        abort_unless(auth()->check() && auth()->user()->can('approve creators'), 403);

        $startDate = $request->get('start_date', now()->startOfMonth());
        $endDate = $request->get('end_date', now()->endOfMonth());

        $earnings = \DB::table('attendee_bookings')
            ->join('events', 'attendee_bookings.event_id', '=', 'events.id')
            ->where('events.user_id', $vendor->id)
            ->whereBetween('attendee_bookings.created_at', [$startDate, $endDate])
            ->select(
                \DB::raw('DATE(attendee_bookings.created_at) as date'),
                \DB::raw('COUNT(*) as total_bookings'),
                \DB::raw('SUM(attendee_bookings.final_price) as total_earnings')
            )
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        $totalEarnings = $earnings->sum('total_earnings');
        $totalBookings = $earnings->sum('total_bookings');

        return view('events::admin.vendors.earnings', compact('vendor', 'earnings', 'totalEarnings', 'totalBookings', 'startDate', 'endDate'));
    }
}
