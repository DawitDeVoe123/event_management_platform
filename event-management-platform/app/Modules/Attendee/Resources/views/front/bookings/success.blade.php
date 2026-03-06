@extends('layouts.app')

@section('title', 'Booking Successful')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-lg border-0 rounded-lg text-center">
                <div class="card-body p-5">
                    <!-- Success Icon -->
                    <div class="mb-4">
                        <div class="rounded-circle bg-success d-inline-flex p-4">
                            <i class="fas fa-check-circle text-white fa-4x"></i>
                        </div>
                    </div>
                    
                    <h1 class="display-4 mb-3">Booking Successful!</h1>
                    <p class="lead text-muted mb-4">Thank you for your booking. Your tickets have been confirmed.</p>
                    
                    <!-- Booking Details Card -->
                    <div class="card bg-light mb-4">
                        <div class="card-body">
                            <h5 class="card-title text-primary mb-3">Booking Details</h5>
                            <div class="row">
                                <div class="col-sm-6 text-sm-right">
                                    <strong>Booking Number:</strong>
                                </div>
                                <div class="col-sm-6 text-sm-left">
                                    <span class="badge badge-primary badge-lg">{{ $booking->booking_number }}</span>
                                </div>
                            </div>
                            <hr class="my-2">
                            <div class="row">
                                <div class="col-sm-6 text-sm-right">
                                    <strong>Event:</strong>
                                </div>
                                <div class="col-sm-6 text-sm-left">
                                    {{ $booking->event->title }}
                                </div>
                            </div>
                            <hr class="my-2">
                            <div class="row">
                                <div class="col-sm-6 text-sm-right">
                                    <strong>Date:</strong>
                                </div>
                                <div class="col-sm-6 text-sm-left">
                                    {{ $booking->event->start_date->format('F d, Y - h:i A') }}
                                </div>
                            </div>
                            <hr class="my-2">
                            <div class="row">
                                <div class="col-sm-6 text-sm-right">
                                    <strong>Venue:</strong>
                                </div>
                                <div class="col-sm-6 text-sm-left">
                                    {{ $booking->event->venue }}
                                </div>
                            </div>
                            <hr class="my-2">
                            <div class="row">
                                <div class="col-sm-6 text-sm-right">
                                    <strong>Tickets:</strong>
                                </div>
                                <div class="col-sm-6 text-sm-left">
                                    {{ $booking->ticketType->name }} ({{ $booking->quantity }} tickets)
                                </div>
                            </div>
                            <hr class="my-2">
                            <div class="row">
                                <div class="col-sm-6 text-sm-right">
                                    <strong>Total Paid:</strong>
                                </div>
                                <div class="col-sm-6 text-sm-left">
                                    <span class="text-success font-weight-bold">${{ number_format($booking->final_price, 2) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    @php
                        $primaryTicket = $booking->tickets->first();
                    @endphp
                    @if($primaryTicket)
                        <div class="card bg-white border mb-4">
                            <div class="card-body text-center">
                                <h5 class="card-title text-primary mb-3">Your Check-in QR Code</h5>
                                @php
                                    $qrValue = (string) $primaryTicket->qr_code;
                                    $qrPrimaryUrl = 'https://quickchart.io/qr?size=220&text=' . urlencode($qrValue);
                                    $qrBackupUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=' . urlencode($qrValue);
                                @endphp
                                <img
                                    src="{{ $qrPrimaryUrl }}"
                                    alt="Check-in QR Code"
                                    width="220"
                                    height="220"
                                    class="img-fluid border rounded p-2 bg-white"
                                    onerror="if (!this.dataset.triedBackup) { this.dataset.triedBackup = '1'; this.src='{{ $qrBackupUrl }}'; } else { this.style.display='none'; var fallback = document.getElementById('qr-fallback-{{ $primaryTicket->id }}'); if (fallback) fallback.style.display='block'; }"
                                >
                                <div id="qr-fallback-{{ $primaryTicket->id }}" class="alert alert-warning mt-3 mb-0" style="display:none;">
                                    Unable to load QR image. Use this QR token at check-in:
                                    <div class="mt-2"><code>{{ $primaryTicket->qr_code }}</code></div>
                                </div>
                                <div class="mt-3">
                                    <div><strong>Ticket Number:</strong> {{ $primaryTicket->ticket_number }}</div>
                                    <div><strong>QR Token:</strong> <code>{{ $primaryTicket->qr_code }}</code></div>
                                </div>
                                <small class="text-muted d-block mt-2">
                                    Present this QR code at check-in. Admin scan verifies your ticket instantly.
                                </small>
                            </div>
                        </div>
                    @endif

                    <!-- Action Buttons -->
                    <div class="row">
                        <div class="col-md-6 mb-2">
                            <a href="{{ route('attendee.front.bookings.show', $booking) }}" class="btn btn-success btn-lg btn-block">
                                <i class="fas fa-ticket-alt mr-2"></i> View Booking
                            </a>
                        </div>
                        <div class="col-md-6 mb-2">
                            <a href="{{ route('attendee.front.account.bookings') }}" class="btn btn-primary btn-lg btn-block">
                                <i class="fas fa-list mr-2"></i> My Bookings
                            </a>
                        </div>
                    </div>
                    
                    <div class="mt-4">
                        <a href="{{ route('attendee.front.account.dashboard') }}" class="btn btn-outline-secondary">
                            <i class="fas fa-user mr-2"></i> Go to Dashboard
                        </a>
                        <a href="/" class="btn btn-outline-primary">
                            <i class="fas fa-home mr-2"></i> Home
                        </a>
                    </div>
                    
                    <!-- Email Confirmation Message -->
                    <div class="alert alert-info mt-4 mb-0">
                        <i class="fas fa-envelope mr-2"></i>
                        A confirmation email has been sent to <strong>{{ auth()->user()->email }}</strong>
                    </div>

                    <div class="mt-4 pt-3 border-top">
                        <p class="text-muted mb-2">Need a portable copy of this confirmation?</p>
                        <a href="{{ route('attendee.front.bookings.success.pdf', $booking) }}" class="btn btn-success">
                            <i class="fas fa-file-pdf mr-2"></i> Download as PDF
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.badge-lg {
    font-size: 1rem;
    padding: 0.5rem 1rem;
}
</style>
@endsection
