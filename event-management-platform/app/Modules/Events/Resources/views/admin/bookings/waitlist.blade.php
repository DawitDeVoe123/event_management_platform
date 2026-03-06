@extends('layouts.admin')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Waitlist Management</h1>
            <p class="text-sm text-gray-600">View users waiting for full events and track promotions.</p>
        </div>
        <a href="{{ route('admin.events.bookings.index') }}"
           class="inline-flex items-center rounded-md border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
            Back to Bookings
        </a>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-4">
        <div class="rounded-lg border border-gray-200 bg-white p-4">
            <p class="text-sm text-gray-600">Total Entries</p>
            <p class="mt-1 text-2xl font-semibold text-gray-900">{{ $stats['total'] ?? 0 }}</p>
        </div>
        <div class="rounded-lg border border-gray-200 bg-white p-4">
            <p class="text-sm text-gray-600">Waiting</p>
            <p class="mt-1 text-2xl font-semibold text-amber-700">{{ $stats['waiting'] ?? 0 }}</p>
        </div>
        <div class="rounded-lg border border-gray-200 bg-white p-4">
            <p class="text-sm text-gray-600">Converted</p>
            <p class="mt-1 text-2xl font-semibold text-emerald-700">{{ $stats['converted'] ?? 0 }}</p>
        </div>
        <div class="rounded-lg border border-gray-200 bg-white p-4">
            <p class="text-sm text-gray-600">Other</p>
            <p class="mt-1 text-2xl font-semibold text-slate-700">{{ $stats['other'] ?? 0 }}</p>
        </div>
    </div>

    <div class="rounded-lg border border-gray-200 bg-white p-4">
        <form method="GET" class="grid grid-cols-1 gap-3 md:grid-cols-4">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search user or event..." class="rounded-md border-gray-300">
            <select name="status" class="rounded-md border-gray-300">
                <option value="">All Statuses</option>
                @foreach(['waiting', 'converted', 'notified', 'skipped'] as $status)
                    <option value="{{ $status }}" {{ request('status') === $status ? 'selected' : '' }}>{{ ucfirst($status) }}</option>
                @endforeach
            </select>
            <select name="event_id" class="rounded-md border-gray-300">
                <option value="">All Events</option>
                @foreach($events as $event)
                    <option value="{{ $event->id }}" {{ (string)request('event_id') === (string)$event->id ? 'selected' : '' }}>{{ $event->title }}</option>
                @endforeach
            </select>
            <div class="flex gap-2">
                <button type="submit" class="rounded-md bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">Filter</button>
                <a href="{{ route('admin.events.bookings.waitlist') }}" class="rounded-md border border-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-50">Reset</a>
            </div>
        </form>
    </div>

    <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Event</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">User</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Ticket Type</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Qty</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Position</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Status</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Joined</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Notified</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 bg-white">
                @forelse($entries as $entry)
                    <tr>
                        <td class="px-4 py-3 text-sm text-gray-800">{{ $entry->event?->title ?? 'N/A' }}</td>
                        <td class="px-4 py-3 text-sm text-gray-700">
                            <div>{{ trim(($entry->user->first_name ?? '') . ' ' . ($entry->user->last_name ?? '')) ?: ($entry->user->name ?? 'N/A') }}</div>
                            <div class="text-xs text-gray-500">{{ $entry->user?->email ?? 'N/A' }}</div>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-700">{{ $entry->ticketType?->name ?? 'N/A' }}</td>
                        <td class="px-4 py-3 text-sm text-gray-700">{{ $entry->quantity }}</td>
                        <td class="px-4 py-3 text-sm font-semibold text-gray-900">#{{ $entry->position }}</td>
                        <td class="px-4 py-3 text-sm">
                            <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold
                                {{ $entry->status === 'waiting' ? 'bg-amber-100 text-amber-800' : '' }}
                                {{ $entry->status === 'converted' ? 'bg-emerald-100 text-emerald-800' : '' }}
                                {{ $entry->status === 'notified' ? 'bg-blue-100 text-blue-800' : '' }}
                                {{ $entry->status === 'skipped' ? 'bg-gray-100 text-gray-700' : '' }}">
                                {{ ucfirst($entry->status) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-700">{{ $entry->created_at?->format('Y-m-d H:i') }}</td>
                        <td class="px-4 py-3 text-sm text-gray-700">{{ $entry->notified_at?->format('Y-m-d H:i') ?? '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-4 py-6 text-center text-sm text-gray-500">No waitlist entries found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>
        {{ $entries->links() }}
    </div>
</div>
@endsection
