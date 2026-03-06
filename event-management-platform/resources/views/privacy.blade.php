@extends('layouts.public')

@section('title', 'Privacy Policy - EventFlow')

@section('content')
<div class="hero-gradient text-white py-16">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <h1 class="text-4xl font-bold mb-3">Privacy Policy</h1>
        <p class="text-white/90">Last updated: {{ now()->format('F d, Y') }}</p>
    </div>
</div>

<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="event-panel rounded-2xl p-8 space-y-6">
        <section>
            <h2 class="event-title text-xl font-semibold mb-2">1. Information We Collect</h2>
            <p class="event-muted">We collect account details (name, email, phone), booking details, payment references, and usage logs needed to run EventFlow.</p>
        </section>

        <section>
            <h2 class="event-title text-xl font-semibold mb-2">2. How We Use Information</h2>
            <p class="event-muted">Your information is used to create accounts, process bookings, issue confirmations, support check-in, and improve platform reliability.</p>
        </section>

        <section>
            <h2 class="event-title text-xl font-semibold mb-2">3. Sharing of Information</h2>
            <p class="event-muted">We only share required information with event organizers and service providers (such as payment tools) to deliver booking services.</p>
        </section>

        <section>
            <h2 class="event-title text-xl font-semibold mb-2">4. Data Retention</h2>
            <p class="event-muted">We retain account and booking records as needed for legal, security, and operational reasons, then delete or anonymize data where appropriate.</p>
        </section>

        <section>
            <h2 class="event-title text-xl font-semibold mb-2">5. Your Choices</h2>
            <p class="event-muted">You may request updates to your profile data or request account deletion by contacting support.</p>
        </section>

        <section>
            <h2 class="event-title text-xl font-semibold mb-2">6. Contact</h2>
            <p class="event-muted">For privacy questions, contact us at <a href="mailto:support@eventflow.com" class="event-title hover:underline">support@eventflow.com</a>.</p>
        </section>
    </div>
</div>
@endsection
