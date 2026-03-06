@extends('layouts.admin')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Bookings Management</h1>
            <p class="text-sm text-gray-600">Manage all event bookings with exports, analytics, and check-ins.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.events.bookings.analytics', request()->query()) }}"
               class="inline-flex items-center rounded-md border border-purple-200 bg-purple-50 px-3 py-2 text-sm font-medium text-purple-700 hover:bg-purple-100">
                Analytics
            </a>
            <a href="{{ route('admin.events.bookings.export', request()->query()) }}"
               class="inline-flex items-center rounded-md border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm font-medium text-emerald-700 hover:bg-emerald-100">
                Export CSV
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <div class="rounded-lg border border-gray-200 bg-white p-4">
            <p class="text-sm text-gray-600">Total</p>
            <p class="mt-1 text-2xl font-semibold text-gray-900">{{ $stats['total_bookings'] ?? 0 }}</p>
        </div>
        <div class="rounded-lg border border-gray-200 bg-white p-4">
            <p class="text-sm text-gray-600">Confirmed</p>
            <p class="mt-1 text-2xl font-semibold text-green-700">{{ $stats['confirmed_bookings'] ?? 0 }}</p>
        </div>
        <div class="rounded-lg border border-gray-200 bg-white p-4">
            <p class="text-sm text-gray-600">Pending</p>
            <p class="mt-1 text-2xl font-semibold text-amber-700">{{ $stats['pending_bookings'] ?? 0 }}</p>
        </div>
        <div class="rounded-lg border border-gray-200 bg-white p-4">
            <p class="text-sm text-gray-600">Cancelled</p>
            <p class="mt-1 text-2xl font-semibold text-red-700">{{ $stats['cancelled_bookings'] ?? 0 }}</p>
        </div>
        <div class="rounded-lg border border-gray-200 bg-white p-4">
            <p class="text-sm text-gray-600">Revenue</p>
            <p class="mt-1 text-2xl font-semibold text-blue-700">${{ number_format($stats['total_revenue'] ?? 0, 2) }}</p>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
        <div class="rounded-lg border border-gray-200 bg-white p-4 xl:col-span-2">
            <div class="mb-3 flex items-center justify-between">
                <h2 class="text-base font-semibold text-gray-900">Bookings & Revenue Trend (Last 14 Days)</h2>
                <span class="text-xs text-gray-500">Uses current filters</span>
            </div>
            @php
                $fallbackLabels = $chartLabels ?? [];
                $fallbackBookings = $chartBookings ?? [];
                $maxBookingValue = max(1, (int) collect($fallbackBookings)->max());
            @endphp
            <div class="mb-4 rounded-lg border border-gray-100 bg-gray-50 p-3">
                <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-500">Quick Graph (always visible)</p>
                <div class="grid h-28 items-end gap-1" style="grid-template-columns: repeat(14, minmax(0, 1fr));">
                    @foreach($fallbackBookings as $index => $value)
                        @php
                            $barHeight = max(4, (int) round(((int) $value / $maxBookingValue) * 100));
                        @endphp
                        <div class="rounded-sm bg-blue-500" style="height: {{ $barHeight }}%" title="{{ $fallbackLabels[$index] ?? '' }}: {{ $value }} bookings"></div>
                    @endforeach
                </div>
            </div>
            <div class="h-72">
                <canvas id="bookingsTrendChart"></canvas>
            </div>
        </div>
        <div class="rounded-lg border border-gray-200 bg-white p-4">
            <h2 class="mb-3 text-base font-semibold text-gray-900">Status Breakdown</h2>
            @php
                $statusLabelsLocal = $statusChartLabels ?? [];
                $statusDataLocal = $statusChartData ?? [];
                $statusMax = max(1, (int) collect($statusDataLocal)->max());
                $statusColors = ['#22c55e', '#f59e0b', '#3b82f6', '#ef4444', '#a855f7'];
            @endphp
            <div class="mb-4 space-y-2">
                @foreach($statusLabelsLocal as $i => $label)
                    @php
                        $val = (int) ($statusDataLocal[$i] ?? 0);
                        $pct = (int) round(($val / $statusMax) * 100);
                        $color = $statusColors[$i % count($statusColors)];
                    @endphp
                    <div>
                        <div class="mb-1 flex justify-between text-xs text-gray-600">
                            <span>{{ $label }}</span><span>{{ $val }}</span>
                        </div>
                        <div class="h-2 overflow-hidden rounded-full bg-gray-200">
                            <div class="h-2 rounded-full" style="width: {{ max(4, $pct) }}%; background: {{ $color }};"></div>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="h-72">
                <canvas id="statusBreakdownChart"></canvas>
            </div>
        </div>
    </div>

    <div class="rounded-lg border border-gray-200 bg-white p-4">
        <form method="GET" class="grid grid-cols-1 gap-3 md:grid-cols-7">
            <input type="date" name="date_from" value="{{ request('date_from') }}" class="rounded-md border-gray-300">
            <input type="date" name="date_to" value="{{ request('date_to') }}" class="rounded-md border-gray-300">
            <select name="status" class="rounded-md border-gray-300">
                <option value="">All Statuses</option>
                @foreach(['pending', 'confirmed', 'cancelled', 'refunded', 'completed'] as $status)
                    <option value="{{ $status }}" {{ request('status') === $status ? 'selected' : '' }}>{{ ucfirst($status) }}</option>
                @endforeach
            </select>
            <select name="payment_status" class="rounded-md border-gray-300">
                <option value="">All Payment</option>
                @foreach(['paid', 'pending', 'failed', 'refunded'] as $paymentStatus)
                    <option value="{{ $paymentStatus }}" {{ request('payment_status') === $paymentStatus ? 'selected' : '' }}>{{ ucfirst($paymentStatus) }}</option>
                @endforeach
            </select>
            <select name="event_id" class="rounded-md border-gray-300">
                <option value="">All Events</option>
                @foreach($events as $event)
                    <option value="{{ $event->id }}" {{ (string)request('event_id') === (string)$event->id ? 'selected' : '' }}>
                        {{ $event->title }}
                    </option>
                @endforeach
            </select>
            <button type="submit" class="rounded-md bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">Apply Filters</button>
            <a href="{{ route('admin.events.bookings.index') }}" class="rounded-md border border-gray-300 px-4 py-2 text-center text-gray-700 hover:bg-gray-50">Reset</a>
        </form>
    </div>

    <form id="bulk-checkin-form" action="{{ route('admin.events.bookings.bulk-check-in') }}" method="POST" class="space-y-3">
        @csrf
        <div class="flex flex-col gap-2 rounded-lg border border-gray-200 bg-white p-3 md:flex-row md:items-center md:justify-between">
            <p class="text-sm text-gray-600">
                <span id="selectedCount" class="font-semibold text-gray-900">0</span> selected
            </p>
            <div class="flex items-center gap-2">
                <button type="submit" id="bulkCheckInBtn" disabled
                        class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50">
                    Check-in Selected
                </button>
            </div>
        </div>

        <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                        <input id="selectAllRows" type="checkbox" class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                    </th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Booking #</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Event</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Customer</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Qty</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Amount</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Status</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Payment</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Date</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 bg-white">
                @forelse($bookings as $booking)
                    <tr>
                        <td class="px-4 py-3 text-sm">
                            <input type="checkbox"
                                   name="booking_ids[]"
                                   value="{{ $booking->id }}"
                                   class="booking-checkbox h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                                   {{ $booking->checked_in_at ? 'disabled' : '' }}>
                        </td>
                        <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ $booking->booking_number }}</td>
                        <td class="px-4 py-3 text-sm text-gray-700">{{ $booking->event?->title ?? 'N/A' }}</td>
                        <td class="px-4 py-3 text-sm text-gray-700">{{ trim(($booking->user->first_name ?? '') . ' ' . ($booking->user->last_name ?? '')) ?: ($booking->user->name ?? 'N/A') }}</td>
                        <td class="px-4 py-3 text-sm text-gray-700">{{ $booking->quantity }}</td>
                        <td class="px-4 py-3 text-sm font-medium text-gray-900">${{ number_format((float) $booking->final_price, 2) }}</td>
                        <td class="px-4 py-3 text-sm">
                            <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold
                                {{ $booking->status === 'confirmed' ? 'bg-green-100 text-green-800' : '' }}
                                {{ $booking->status === 'pending' ? 'bg-amber-100 text-amber-800' : '' }}
                                {{ in_array($booking->status, ['cancelled', 'refunded']) ? 'bg-red-100 text-red-800' : '' }}
                                {{ $booking->status === 'completed' ? 'bg-blue-100 text-blue-800' : '' }}">
                                {{ ucfirst($booking->status) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-sm">
                            <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold
                                {{ ($booking->payment_status ?? '') === 'paid' ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-700' }}">
                                {{ ucfirst($booking->payment_status ?? 'N/A') }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-700">{{ $booking->created_at?->format('Y-m-d H:i') }}</td>
                        <td class="px-4 py-3 text-sm">
                            <div class="flex items-center gap-3">
                                <a href="{{ route('admin.events.bookings.show', $booking) }}" class="text-blue-600 hover:text-blue-800">View</a>
                                @if(!$booking->checked_in_at)
                                    <button type="button"
                                            class="single-checkin-btn text-indigo-600 hover:text-indigo-800"
                                            data-url="{{ route('admin.events.bookings.check-in', $booking) }}">
                                        Check-in
                                    </button>
                                @else
                                    <span class="text-xs font-medium text-green-700">Checked In</span>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="px-4 py-6 text-center text-sm text-gray-500">No bookings found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        </div>
    </form>

    <div>
        {{ $bookings->links() }}
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const chartLabels = @json($chartLabels ?? []);
    const chartBookings = @json($chartBookings ?? []);
    const chartRevenue = @json($chartRevenue ?? []);
    const statusLabels = @json($statusChartLabels ?? []);
    const statusData = @json($statusChartData ?? []);

    if (window.Chart) {
        const trendCanvas = document.getElementById('bookingsTrendChart');
        if (trendCanvas) {
            new Chart(trendCanvas, {
                type: 'line',
                data: {
                    labels: chartLabels,
                    datasets: [
                        {
                            label: 'Bookings',
                            data: chartBookings,
                            borderColor: '#2563eb',
                            backgroundColor: 'rgba(37, 99, 235, 0.15)',
                            borderWidth: 2,
                            tension: 0.35,
                            yAxisID: 'y',
                        },
                        {
                            label: 'Revenue ($)',
                            data: chartRevenue,
                            borderColor: '#0f766e',
                            backgroundColor: 'rgba(15, 118, 110, 0.12)',
                            borderWidth: 2,
                            tension: 0.35,
                            yAxisID: 'y1',
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: { display: true, text: 'Bookings' },
                            ticks: { precision: 0 },
                            grid: { color: 'rgba(148, 163, 184, 0.2)' }
                        },
                        y1: {
                            beginAtZero: true,
                            position: 'right',
                            title: { display: true, text: 'Revenue ($)' },
                            grid: { drawOnChartArea: false }
                        },
                        x: {
                            grid: { display: false }
                        }
                    },
                    plugins: {
                        legend: { position: 'bottom' }
                    }
                }
            });
        }

        const statusCanvas = document.getElementById('statusBreakdownChart');
        if (statusCanvas) {
            new Chart(statusCanvas, {
                type: 'doughnut',
                data: {
                    labels: statusLabels,
                    datasets: [{
                        data: statusData,
                        backgroundColor: ['#22c55e', '#f59e0b', '#3b82f6', '#ef4444', '#a855f7'],
                        borderWidth: 0,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom' }
                    }
                }
            });
        }
    }

    const csrfToken = @json(csrf_token());
    const selectAll = document.getElementById('selectAllRows');
    const checkboxes = Array.from(document.querySelectorAll('.booking-checkbox'));
    const selectedCount = document.getElementById('selectedCount');
    const bulkButton = document.getElementById('bulkCheckInBtn');
    const bulkForm = document.getElementById('bulk-checkin-form');

    function updateSelectionState() {
        const enabled = checkboxes.filter(cb => !cb.disabled);
        const selected = enabled.filter(cb => cb.checked);

        selectedCount.textContent = String(selected.length);
        bulkButton.disabled = selected.length === 0;

        if (enabled.length === 0) {
            selectAll.checked = false;
            selectAll.indeterminate = false;
            return;
        }

        selectAll.checked = selected.length === enabled.length;
        selectAll.indeterminate = selected.length > 0 && selected.length < enabled.length;
    }

    selectAll?.addEventListener('change', function () {
        const isChecked = this.checked;
        checkboxes.forEach(cb => {
            if (!cb.disabled) {
                cb.checked = isChecked;
            }
        });
        updateSelectionState();
    });

    checkboxes.forEach(cb => {
        cb.addEventListener('change', updateSelectionState);
    });

    bulkForm?.addEventListener('submit', function (e) {
        if (bulkButton.disabled) {
            e.preventDefault();
            return;
        }

        if (!confirm('Check in selected attendees now?')) {
            e.preventDefault();
        }
    });

    document.querySelectorAll('.single-checkin-btn').forEach(btn => {
        btn.addEventListener('click', async function () {
            if (!confirm('Check in this attendee now?')) {
                return;
            }

            try {
                const response = await fetch(this.dataset.url, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                    },
                });

                const data = await response.json();
                if (!response.ok || !data.success) {
                    alert(data.message || 'Unable to check in attendee.');
                    return;
                }

                window.location.reload();
            } catch (error) {
                alert('Unable to check in attendee right now.');
            }
        });
    });

    updateSelectionState();
});
</script>
@endpush
