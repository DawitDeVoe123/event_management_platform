@extends('layouts.admin')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Booking Analytics</h1>
            <p class="text-sm text-gray-600">From {{ \Illuminate\Support\Carbon::parse($startDate)->format('Y-m-d') }} to {{ \Illuminate\Support\Carbon::parse($endDate)->format('Y-m-d') }}</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.events.bookings.index') }}"
               class="rounded-md border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                Back to Bookings
            </a>
            <a href="{{ route('admin.events.bookings.export', ['date_from' => \Illuminate\Support\Carbon::parse($startDate)->format('Y-m-d'), 'date_to' => \Illuminate\Support\Carbon::parse($endDate)->format('Y-m-d')]) }}"
               class="rounded-md border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm font-medium text-emerald-700 hover:bg-emerald-100">
                Export Range CSV
            </a>
        </div>
    </div>

    <div class="rounded-lg border border-gray-200 bg-white p-4">
        <form method="GET" class="grid grid-cols-1 gap-3 md:grid-cols-4">
            <input type="date" name="start_date" value="{{ \Illuminate\Support\Carbon::parse($startDate)->format('Y-m-d') }}" class="rounded-md border-gray-300">
            <input type="date" name="end_date" value="{{ \Illuminate\Support\Carbon::parse($endDate)->format('Y-m-d') }}" class="rounded-md border-gray-300">
            <button type="submit" class="rounded-md bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">Update Range</button>
            <a href="{{ route('admin.events.bookings.analytics') }}" class="rounded-md border border-gray-300 px-4 py-2 text-center text-gray-700 hover:bg-gray-50">Reset</a>
        </form>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="rounded-lg border border-gray-200 bg-white p-4">
            <p class="text-sm text-gray-500">Total Bookings</p>
            <p class="text-2xl font-semibold text-gray-900">{{ $summary['total_bookings'] ?? 0 }}</p>
        </div>
        <div class="rounded-lg border border-gray-200 bg-white p-4">
            <p class="text-sm text-gray-500">Total Revenue</p>
            <p class="text-2xl font-semibold text-gray-900">${{ number_format((float)($summary['total_revenue'] ?? 0), 2) }}</p>
        </div>
        <div class="rounded-lg border border-gray-200 bg-white p-4">
            <p class="text-sm text-gray-500">Avg Booking Value</p>
            <p class="text-2xl font-semibold text-gray-900">${{ number_format((float)($summary['avg_booking_value'] ?? 0), 2) }}</p>
        </div>
    </div>

    <div class="rounded-lg border border-gray-200 bg-white p-4">
        <h2 class="mb-3 text-lg font-semibold text-gray-900">Top Events</h2>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Event</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Bookings</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Revenue</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white">
                    @forelse($topEvents as $item)
                        <tr>
                            <td class="px-4 py-3 text-sm text-gray-700">{{ $item->event?->title ?? 'N/A' }}</td>
                            <td class="px-4 py-3 text-sm text-gray-700">{{ $item->total_bookings }}</td>
                            <td class="px-4 py-3 text-sm text-gray-900">${{ number_format((float)$item->total_revenue, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-4 py-6 text-center text-sm text-gray-500">No analytics data.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
