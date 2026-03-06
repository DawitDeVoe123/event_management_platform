@extends('layouts.app')

@section('title', 'My Bookings')

@section('content')
<div class="grid grid-cols-1 gap-6 md:grid-cols-4">
    <aside class="md:col-span-1">
        <div class="rounded-xl bg-white p-4 shadow-sm">
            <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-500">Account</h2>
            <nav class="space-y-1 text-sm">
                <a href="{{ route('attendee.front.account.dashboard') }}" class="block rounded-md px-3 py-2 text-slate-700 hover:bg-slate-100">Dashboard</a>
                <a href="{{ route('attendee.front.account.bookings') }}" class="block rounded-md bg-blue-50 px-3 py-2 font-medium text-blue-700">My Bookings</a>
                <a href="{{ route('attendee.front.account.profile') }}" class="block rounded-md px-3 py-2 text-slate-700 hover:bg-slate-100">Profile</a>
            </nav>
        </div>
    </aside>

    <section class="md:col-span-3">
        <div class="rounded-xl bg-white p-5 shadow-sm">
            <h1 class="text-xl font-semibold">My Bookings</h1>
            <p class="mt-1 text-sm text-slate-500">All bookings linked to your account.</p>

            <div class="mt-4 space-y-3">
                @forelse($bookings as $booking)
                    <article class="rounded-lg border border-slate-200 p-4">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h3 class="font-semibold text-slate-900">{{ $booking->event->title }}</h3>
                                <p class="mt-1 text-sm text-slate-600">{{ $booking->event->start_date->format('M d, Y h:i A') }} • {{ $booking->event->venue }}</p>
                                <p class="mt-1 text-sm text-slate-600">
                                    {{ $booking->ticketType->name }} • {{ $booking->quantity }} ticket(s) • #{{ $booking->booking_number }}
                                </p>
                            </div>
                            <div class="text-right">
                                <p class="text-sm text-slate-500">Total</p>
                                <p class="text-lg font-semibold">${{ number_format($booking->final_price, 2) }}</p>
                                <a href="{{ route('attendee.front.bookings.show', $booking) }}" class="mt-2 inline-block rounded-md border border-slate-300 px-3 py-1.5 text-sm text-slate-700 hover:bg-slate-50">
                                    View Details
                                </a>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="rounded-lg border border-dashed border-slate-300 p-8 text-center text-slate-500">
                        No bookings found.
                    </div>
                @endforelse
            </div>

            <div class="mt-5">
                {{ $bookings->withQueryString()->links() }}
            </div>
        </div>
    </section>
</div>
@endsection
