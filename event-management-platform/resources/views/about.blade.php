@extends('layouts.public')

@section('title', 'About Us - EventFlow')

@section('content')
<!-- Hero Section -->
<div class="hero-gradient text-white py-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <h1 class="text-4xl md:text-5xl font-bold mb-4">About EventFlow</h1>
        <p class="text-xl mb-8 opacity-90 max-w-3xl mx-auto">
            We're on a mission to connect people through amazing events and experiences
        </p>
    </div>
</div>

<!-- Mission Section -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-12 items-center">
        <div>
            <h2 class="text-3xl font-bold text-gray-900 mb-6">Our Mission</h2>
            <p class="text-lg text-gray-600 mb-4">
                EventFlow was founded with a simple idea: to make event discovery and booking 
                seamless, enjoyable, and accessible to everyone.
            </p>
            <p class="text-lg text-gray-600 mb-4">
                We believe that great events bring people together, create lasting memories, 
                and foster meaningful connections. Whether it's a professional conference, 
                a hands-on workshop, or a casual meetup, we're here to help you find and 
                attend the perfect event.
            </p>
            <p class="text-lg text-gray-600">
                For event creators, we provide powerful tools to manage registrations, 
                sell tickets, and grow their audience. We're committed to making event 
                management simple and effective.
            </p>
        </div>
        <div class="event-panel rounded-2xl p-8">
            <div class="grid grid-cols-2 gap-4">
                <div class="text-center">
                    <div class="text-4xl font-bold mb-2" style="color: var(--ev-primary);">500+</div>
                    <div class="text-gray-600">Events Hosted</div>
                </div>
                <div class="text-center">
                    <div class="text-4xl font-bold mb-2" style="color: var(--ev-primary);">10k+</div>
                    <div class="text-gray-600">Happy Attendees</div>
                </div>
                <div class="text-center">
                    <div class="text-4xl font-bold mb-2" style="color: var(--ev-primary);">100+</div>
                    <div class="text-gray-600">Event Creators</div>
                </div>
                <div class="text-center">
                    <div class="text-4xl font-bold mb-2" style="color: var(--ev-primary);">50+</div>
                    <div class="text-gray-600">Cities</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Values Section -->
<div class="py-16" style="background: linear-gradient(180deg, color-mix(in srgb, var(--ev-surface-soft) 74%, transparent), transparent);">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <h2 class="text-3xl font-bold text-gray-900 text-center mb-12">Our Values</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <div class="event-panel rounded-2xl p-6 text-center">
                <div class="w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4" style="background: color-mix(in srgb, var(--ev-surface-soft) 82%, transparent);">
                    <svg class="w-8 h-8" style="color: var(--ev-primary);" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                </div>
                <h3 class="text-xl font-semibold text-gray-900 mb-2">Community First</h3>
                <p class="text-gray-600">
                    We prioritize building strong, engaged communities around events and shared interests.
                </p>
            </div>

            <div class="event-panel rounded-2xl p-6 text-center">
                <div class="w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4" style="background: color-mix(in srgb, var(--ev-surface-soft) 82%, transparent);">
                    <svg class="w-8 h-8" style="color: var(--ev-primary);" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <h3 class="text-xl font-semibold text-gray-900 mb-2">Quality Experience</h3>
                <p class="text-gray-600">
                    Every event on our platform meets high standards for quality and attendee satisfaction.
                </p>
            </div>

            <div class="event-panel rounded-2xl p-6 text-center">
                <div class="w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4" style="background: color-mix(in srgb, var(--ev-surface-soft) 82%, transparent);">
                    <svg class="w-8 h-8" style="color: var(--ev-primary);" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                </div>
                <h3 class="text-xl font-semibold text-gray-900 mb-2">Innovation</h3>
                <p class="text-gray-600">
                    We continuously improve our platform to make event discovery and management better.
                </p>
            </div>
        </div>
    </div>
</div>

<!-- Team Section -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
    <h2 class="text-3xl font-bold text-gray-900 text-center mb-12">Meet Our Team</h2>
    <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
        <div class="text-center">
            <div class="w-32 h-32 hero-gradient rounded-full mx-auto mb-4 flex items-center justify-center text-white text-3xl font-bold">
                R
            </div>
            <h3 class="text-lg font-semibold text-gray-900">Rediet</h3>
            <p class="text-gray-600">Founder & CEO</p>
        </div>
        
        <div class="text-center">
            <div class="w-32 h-32 hero-gradient rounded-full mx-auto mb-4 flex items-center justify-center text-white text-3xl font-bold">
                S
            </div>
            <h3 class="text-lg font-semibold text-gray-900">Selome</h3>
            <p class="text-gray-600">Head of Events</p>
        </div>
        
        <div class="text-center">
            <div class="w-32 h-32 hero-gradient rounded-full mx-auto mb-4 flex items-center justify-center text-white text-3xl font-bold">
                D
            </div>
            <h3 class="text-lg font-semibold text-gray-900">Dawit</h3>
            <p class="text-gray-600">Technical Lead</p>
        </div>
        
        <div class="text-center">
            <div class="w-32 h-32 hero-gradient rounded-full mx-auto mb-4 flex items-center justify-center text-white text-3xl font-bold">
                ?
            </div>
            <h3 class="text-lg font-semibold text-gray-900">We are hiring</h3>
            <p class="text-gray-600">Community Manager</p>
        </div>
    </div>
</div>

<!-- Contact CTA -->
<div class="hero-gradient py-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <h2 class="text-3xl font-bold text-white mb-4">Want to learn more?</h2>
        <p class="text-xl text-blue-100 mb-8">Get in touch with our team</p>
        <a href="{{ route('contact') }}" class="inline-block event-btn-ghost px-8 py-3 rounded-lg font-semibold transition">
            Contact Us
        </a>
    </div>
</div>
@endsection
