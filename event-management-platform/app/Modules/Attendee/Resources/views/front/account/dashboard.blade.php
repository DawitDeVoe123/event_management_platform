@extends('layouts.app')

@section('title', 'My Dashboard')

@section('content')
<div class="grid grid-cols-1 gap-6 md:grid-cols-4">
    <aside class="md:col-span-1">
        <div class="rounded-xl bg-white p-4 shadow-sm">
            <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-500">Account</h2>
            <nav class="space-y-1 text-sm">
                <a href="{{ route('attendee.front.account.dashboard') }}" class="block rounded-md bg-blue-50 px-3 py-2 font-medium text-blue-700">Dashboard</a>
                <a href="{{ route('attendee.front.account.bookings') }}" class="block rounded-md px-3 py-2 text-slate-700 hover:bg-slate-100">My Bookings</a>
                <a href="{{ route('attendee.front.account.profile') }}" class="block rounded-md px-3 py-2 text-slate-700 hover:bg-slate-100">Profile</a>
            </nav>
        </div>
    </aside>

    <section class="md:col-span-3 space-y-6">
        <div class="rounded-xl bg-white p-5 shadow-sm">
            <h1 class="text-xl font-semibold">My Dashboard</h1>
            <p class="mt-1 text-sm text-slate-500">Overview of your attendee activity.</p>

            <div class="mt-5 grid gap-4 sm:grid-cols-3">
                <div class="rounded-lg border border-slate-200 p-4">
                    <p class="text-sm text-slate-500">Total Bookings</p>
                    <p class="mt-1 text-2xl font-semibold text-slate-900">{{ $stats['total_bookings'] }}</p>
                </div>
                <div class="rounded-lg border border-slate-200 p-4">
                    <p class="text-sm text-slate-500">Upcoming Events</p>
                    <p class="mt-1 text-2xl font-semibold text-slate-900">{{ $stats['upcoming_events'] }}</p>
                </div>
                <div class="rounded-lg border border-slate-200 p-4">
                    <p class="text-sm text-slate-500">Total Spent</p>
                    <p class="mt-1 text-2xl font-semibold text-slate-900">${{ number_format($stats['total_spent'], 2) }}</p>
                </div>
            </div>
        </div>

        <div class="rounded-xl bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-semibold">Recent Bookings</h2>
                <a href="{{ route('attendee.front.account.bookings') }}" class="text-sm font-medium text-blue-600 hover:text-blue-700">View all</a>
            </div>

            <div class="mt-4 space-y-3">
                @forelse($stats['recent_bookings'] as $booking)
                    <article class="rounded-lg border border-slate-200 p-4">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h3 class="font-semibold text-slate-900">{{ $booking->event->title ?? 'Event' }}</h3>
                                <p class="mt-1 text-sm text-slate-600">
                                    {{ optional($booking->event->start_date)->format('M d, Y h:i A') ?? 'Date TBD' }}
                                </p>
                                <p class="mt-1 text-sm text-slate-600">#{{ $booking->booking_number }}</p>
                            </div>
                            <div class="text-right">
                                <p class="text-sm text-slate-500">Total</p>
                                <p class="text-lg font-semibold">${{ number_format((float) $booking->final_price, 2) }}</p>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="rounded-lg border border-dashed border-slate-300 p-8 text-center text-slate-500">
                        No bookings yet.
                    </div>
                @endforelse
            </div>
        </div>
    </section>
</div>
@endsection
