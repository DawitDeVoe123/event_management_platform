@extends('layouts.public')

@section('title', 'Terms of Service - EventFlow')

@section('content')
<div class="hero-gradient text-white py-16">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <h1 class="text-4xl font-bold mb-3">Terms of Service</h1>
        <p class="text-white/90">Last updated: {{ now()->format('F d, Y') }}</p>
    </div>
</div>

<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="event-panel rounded-2xl p-8 space-y-6">
        <section>
            <h2 class="event-title text-xl font-semibold mb-2">1. Use of Platform</h2>
            <p class="event-muted">EventFlow provides event discovery, registration, and ticket booking tools. By using the platform, you agree to these terms.</p>
        </section>

        <section>
            <h2 class="event-title text-xl font-semibold mb-2">2. Accounts and Access</h2>
            <p class="event-muted">You are responsible for your account credentials and activity under your account. Keep your login secure.</p>
        </section>

        <section>
            <h2 class="event-title text-xl font-semibold mb-2">3. Bookings and Payments</h2>
            <p class="event-muted">Ticket availability, pricing, and refund eligibility depend on event settings and organizer rules.</p>
        </section>

        <section>
            <h2 class="event-title text-xl font-semibold mb-2">4. Acceptable Conduct</h2>
            <p class="event-muted">You may not misuse the platform, attempt unauthorized access, or submit fraudulent bookings.</p>
        </section>

        <section>
            <h2 class="event-title text-xl font-semibold mb-2">5. Changes to Service</h2>
            <p class="event-muted">We may update features or terms over time. Continued use after updates means you accept the revised terms.</p>
        </section>

        <section>
            <h2 class="event-title text-xl font-semibold mb-2">6. Contact</h2>
            <p class="event-muted">Questions about these terms can be sent to <a href="mailto:info@eventflow.com" class="event-title hover:underline">info@eventflow.com</a>.</p>
        </section>
    </div>
</div>
@endsection
