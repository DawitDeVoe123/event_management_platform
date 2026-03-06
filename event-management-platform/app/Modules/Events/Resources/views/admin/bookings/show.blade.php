@extends('layouts.admin')

@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-gray-900">Booking {{ $booking->booking_number }}</h1>
        <a href="{{ route('admin.events.bookings.index') }}" class="rounded-md bg-gray-100 px-4 py-2 text-sm text-gray-700 hover:bg-gray-200">Back</a>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <div class="rounded-lg border border-gray-200 bg-white p-5">
            <h2 class="mb-4 text-lg font-semibold text-gray-900">Booking Details</h2>
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between"><dt class="text-gray-500">Status</dt><dd class="text-gray-900">{{ ucfirst($booking->status) }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Quantity</dt><dd class="text-gray-900">{{ $booking->quantity }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Amount</dt><dd class="text-gray-900">${{ number_format((float)$booking->final_price, 2) }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Payment Status</dt><dd class="text-gray-900">{{ ucfirst($booking->payment_status ?? 'n/a') }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Booked At</dt><dd class="text-gray-900">{{ $booking->created_at?->format('Y-m-d H:i') }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Checked In</dt><dd class="text-gray-900">{{ $booking->checked_in_at ? $booking->checked_in_at->format('Y-m-d H:i') : 'No' }}</dd></div>
            </dl>
        </div>

        <div class="rounded-lg border border-gray-200 bg-white p-5">
            <h2 class="mb-4 text-lg font-semibold text-gray-900">Event & Customer</h2>
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between"><dt class="text-gray-500">Event</dt><dd class="text-gray-900">{{ $booking->event?->title ?? 'N/A' }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Customer</dt><dd class="text-gray-900">{{ trim(($booking->user->first_name ?? '') . ' ' . ($booking->user->last_name ?? '')) ?: ($booking->user->name ?? 'N/A') }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Email</dt><dd class="text-gray-900">{{ $booking->user?->email ?? 'N/A' }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Ticket Type</dt><dd class="text-gray-900">{{ $booking->ticketType?->name ?? 'N/A' }}</dd></div>
            </dl>
        </div>
    </div>
</div>
@endsection
