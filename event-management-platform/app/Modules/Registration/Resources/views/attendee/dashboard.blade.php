@extends('layouts.app')

@section('title', 'My Dashboard')

@section('content')
<div class="space-y-6">
    <section class="rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 p-6 text-white shadow-sm">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold">Welcome back, {{ $user->first_name }}!</h1>
                <p class="mt-1 text-blue-100">{{ now()->format('l, F j, Y') }}</p>
            </div>
            <a href="{{ route('events.index') }}" class="rounded-md bg-white px-4 py-2 text-sm font-medium text-slate-900 hover:bg-slate-100">
                Browse Events
            </a>
        </div>
    </section>

    <section class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-xl bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Total Bookings</p>
            <p class="mt-2 text-2xl font-semibold">{{ $statistics['total_bookings'] }}</p>
        </div>
        <div class="rounded-xl bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Upcoming Events</p>
            <p class="mt-2 text-2xl font-semibold">{{ $statistics['upcoming_events'] }}</p>
            <p class="mt-1 text-xs text-slate-500">
                Next: {{ $upcomingBookings->first()?->event->start_date->diffForHumans() ?? 'No events' }}
            </p>
        </div>
        <div class="rounded-xl bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Past Events</p>
            <p class="mt-2 text-2xl font-semibold">{{ $statistics['past_events'] }}</p>
        </div>
        <div class="rounded-xl bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Total Spent</p>
            <p class="mt-2 text-2xl font-semibold">${{ number_format($statistics['total_spent'], 2) }}</p>
        </div>
    </section>

    <section class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="space-y-4 lg:col-span-2">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-semibold">Upcoming Bookings</h2>
                <a href="{{ route('attendee.bookings') }}" class="text-sm font-medium text-blue-700 hover:text-blue-900">View all</a>
            </div>

            @forelse($upcomingBookings as $booking)
                <article class="rounded-xl bg-white p-4 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h3 class="font-semibold">{{ $booking->event->title }}</h3>
                            <p class="mt-1 text-sm text-slate-600">{{ $booking->event->start_date->format('M d, Y h:i A') }} • {{ $booking->event->venue }}</p>
                            <p class="mt-1 text-sm text-slate-600">{{ $booking->quantity }} ticket(s) • #{{ $booking->booking_number ?? ('BKG-' . $booking->id) }}</p>
                        </div>
                        <a href="{{ route('attendee.front.bookings.show', $booking->id) }}" class="rounded-md border border-slate-300 px-3 py-1.5 text-sm text-slate-700 hover:bg-slate-50">
                            Details
                        </a>
                    </div>
                </article>
            @empty
                <div class="rounded-xl bg-white p-8 text-center text-slate-500 shadow-sm">
                    No upcoming events yet.
                </div>
            @endforelse
        </div>

        <div class="space-y-4">
            <h2 class="text-lg font-semibold">Recent Activity</h2>
            <div class="rounded-xl bg-white p-4 shadow-sm">
                @forelse($pastBookings as $booking)
                    <div class="border-b border-slate-100 py-3 last:border-b-0">
                        <p class="font-medium">{{ $booking->event->title }}</p>
                        <p class="text-sm text-slate-500">{{ $booking->event->start_date->format('M d, Y') }}</p>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">No recent activity.</p>
                @endforelse
            </div>
        </div>
    </section>
</div>
@endsection
