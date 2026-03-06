@extends('attendee::admin.layouts.attendee')

@section('page-title', 'Attendee Dashboard')

@section('attendee-content')
<div class="space-y-6">
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <a href="{{ route('admin.attendee.bookings.index') }}" class="block rounded-xl border border-blue-200 bg-blue-50 p-5 hover:bg-blue-100">
            <p class="text-sm font-medium text-blue-700">Total Bookings</p>
            <p class="mt-2 text-3xl font-bold text-blue-900">{{ $stats['total_bookings'] ?? 0 }}</p>
        </a>

        <a href="{{ route('admin.attendee.bookings.index', ['status' => 'confirmed']) }}" class="block rounded-xl border border-green-200 bg-green-50 p-5 hover:bg-green-100">
            <p class="text-sm font-medium text-green-700">Confirmed</p>
            <p class="mt-2 text-3xl font-bold text-green-900">{{ $stats['confirmed_bookings'] ?? 0 }}</p>
        </a>

        <a href="{{ route('admin.attendee.bookings.index', ['status' => 'pending']) }}" class="block rounded-xl border border-amber-200 bg-amber-50 p-5 hover:bg-amber-100">
            <p class="text-sm font-medium text-amber-700">Pending</p>
            <p class="mt-2 text-3xl font-bold text-amber-900">{{ $stats['pending_bookings'] ?? 0 }}</p>
        </a>

        <div class="rounded-xl border border-rose-200 bg-rose-50 p-5">
            <p class="text-sm font-medium text-rose-700">Total Revenue</p>
            <p class="mt-2 text-3xl font-bold text-rose-900">${{ number_format($stats['total_revenue'] ?? 0, 2) }}</p>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div class="rounded-xl border border-gray-200 bg-white p-5 xl:col-span-2">
            <h3 class="text-lg font-semibold text-gray-900">Revenue Overview</h3>
            <div class="mt-4 h-80">
                <canvas id="revenueChart"></canvas>
            </div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-5">
            <h3 class="text-lg font-semibold text-gray-900">Today's Stats</h3>
            <div class="mt-4 space-y-3">
                <div class="rounded-lg border border-gray-200 bg-gray-50 p-4">
                    <p class="text-sm text-gray-600">Today's Bookings</p>
                    <p class="text-2xl font-semibold text-gray-900">{{ $stats['today_bookings'] ?? 0 }}</p>
                </div>
                <div class="rounded-lg border border-gray-200 bg-gray-50 p-4">
                    <p class="text-sm text-gray-600">Today's Revenue</p>
                    <p class="text-2xl font-semibold text-gray-900">${{ number_format($stats['today_revenue'] ?? 0, 2) }}</p>
                </div>
                <div class="rounded-lg border border-gray-200 bg-gray-50 p-4">
                    <p class="text-sm text-gray-600">Today's Check-ins</p>
                    <p class="text-2xl font-semibold text-gray-900">{{ $stats['today_checkins'] ?? 0 }}</p>
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
        <div class="rounded-xl border border-gray-200 bg-white">
            <div class="flex items-center justify-between border-b border-gray-200 px-5 py-4">
                <h3 class="text-lg font-semibold text-gray-900">Recent Bookings</h3>
                <a href="{{ route('admin.attendee.bookings.index') }}" class="rounded-md bg-blue-600 px-3 py-2 text-sm font-medium text-white hover:bg-blue-700">View All</a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Booking #</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Event</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Customer</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Amount</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white">
                        @forelse($recentBookings ?? [] as $booking)
                            <tr>
                                <td class="px-4 py-3 text-sm">
                                    <a href="{{ route('admin.attendee.bookings.show', $booking->id) }}" class="font-medium text-blue-600 hover:text-blue-800">
                                        {{ $booking->booking_number }}
                                    </a>
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $booking->event->title ?? 'N/A' }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ trim(($booking->user->first_name ?? '') . ' ' . ($booking->user->last_name ?? '')) ?: ($booking->user->name ?? 'N/A') }}</td>
                                <td class="px-4 py-3 text-sm font-medium text-gray-900">${{ number_format($booking->final_price ?? 0, 2) }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">{!! $booking->status_label ?? e($booking->status) !!}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-6 text-center text-sm text-gray-500">No recent bookings</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white">
            <div class="border-b border-gray-200 px-5 py-4">
                <h3 class="text-lg font-semibold text-gray-900">Popular Events</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Event</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Bookings</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Revenue</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Utilization</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white">
                        @forelse($popularEvents ?? [] as $event)
                            <tr>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ $event->title ?? 'N/A' }}</td>
                                <td class="px-4 py-3 text-sm">
                                    <span class="inline-flex rounded-full bg-blue-100 px-2.5 py-1 text-xs font-semibold text-blue-700">{{ $event->bookings ?? 0 }}</span>
                                </td>
                                <td class="px-4 py-3 text-sm font-medium text-gray-900">${{ number_format($event->revenue ?? 0, 2) }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700">
                                    <div class="h-2.5 w-full rounded-full bg-gray-200">
                                        <div class="h-2.5 rounded-full bg-green-500" style="width: {{ $event->utilization ?? 0 }}%"></div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-6 text-center text-sm text-gray-500">No data available</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('attendee-scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('revenueChart')?.getContext('2d');
    if (!ctx) {
        return;
    }

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: {!! json_encode($chartLabels ?? ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun']) !!},
            datasets: [{
                label: 'Revenue',
                data: {!! json_encode($chartData ?? [0, 0, 0, 0, 0, 0]) !!},
                borderColor: 'rgb(37, 99, 235)',
                backgroundColor: 'rgba(37, 99, 235, 0.15)',
                tension: 0.25,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return '$' + value;
                        }
                    }
                }
            }
        }
    });
});
</script>
@endpush

