@extends('layouts.public')

@section('title', 'Cookie Policy - EventFlow')

@section('content')
<div class="hero-gradient text-white py-16">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <h1 class="text-4xl font-bold mb-3">Cookie Policy</h1>
        <p class="text-white/90">Last updated: {{ now()->format('F d, Y') }}</p>
    </div>
</div>

<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="event-panel rounded-2xl p-8 space-y-6">
        <section>
            <h2 class="event-title text-xl font-semibold mb-2">1. What Are Cookies</h2>
            <p class="event-muted">Cookies are small text files saved on your device to support login, preferences, and basic analytics.</p>
        </section>

        <section>
            <h2 class="event-title text-xl font-semibold mb-2">2. How We Use Cookies</h2>
            <p class="event-muted">We use cookies for session security, remembering theme settings, and improving user experience.</p>
        </section>

        <section>
            <h2 class="event-title text-xl font-semibold mb-2">3. Types of Cookies</h2>
            <p class="event-muted">Essential cookies keep the platform running. Optional cookies help us understand performance and usage patterns.</p>
        </section>

        <section>
            <h2 class="event-title text-xl font-semibold mb-2">4. Managing Cookies</h2>
            <p class="event-muted">You can manage or delete cookies through your browser settings, but some platform features may not work correctly.</p>
        </section>

        <section>
            <h2 class="event-title text-xl font-semibold mb-2">5. Contact</h2>
            <p class="event-muted">For cookie-related questions, contact <a href="mailto:support@eventflow.com" class="event-title hover:underline">support@eventflow.com</a>.</p>
        </section>
    </div>
</div>
@endsection
