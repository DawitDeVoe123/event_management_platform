@extends('layouts.public')

@section('title', 'Contact Us - EventFlow')

@section('content')
<!-- Hero Section -->
<div class="hero-gradient text-white py-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <h1 class="text-4xl md:text-5xl font-bold mb-4">Contact Us</h1>
        <p class="text-xl mb-8 opacity-90 max-w-3xl mx-auto">
            Get in touch with our team. We'd love to hear from you!
        </p>
    </div>
</div>

<!-- Contact Section -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
        <!-- Contact Information -->
        <div class="md:col-span-1">
            <div class="event-panel rounded-2xl p-6">
                <h2 class="text-2xl font-bold text-gray-900 mb-6">Get in Touch</h2>
                
                <div class="space-y-6">
                    <!-- Address -->
                    <div class="flex items-start">
                        <div class="flex-shrink-0">
                            <svg class="h-6 w-6" style="color: var(--ev-primary);" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </div>
                        <div class="ml-4">
                            <h3 class="text-lg font-medium text-gray-900">Address</h3>
                            <p class="mt-1 text-gray-600">
                                Bole Sub City<br>
                                Addis Abeba<br>
                                Ethiopia
                            </p>
                        </div>
                    </div>

                    <!-- Email -->
                    <div class="flex items-start">
                        <div class="flex-shrink-0">
                            <svg class="h-6 w-6" style="color: var(--ev-primary);" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <div class="ml-4">
                            <h3 class="text-lg font-medium text-gray-900">Email</h3>
                            <p class="mt-1 text-gray-600">
                                <a href="mailto:info@eventflow.com" class="event-title hover:underline">
                                    info@eventflow.com
                                </a><br>
                                <a href="mailto:support@eventflow.com" class="event-title hover:underline">
                                    support@eventflow.com
                                </a>
                            </p>
                        </div>
                    </div>

                    <!-- Phone -->
                    <div class="flex items-start">
                        <div class="flex-shrink-0">
                            <svg class="h-6 w-6" style="color: var(--ev-primary);" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                            </svg>
                        </div>
                        <div class="ml-4">
                            <h3 class="text-lg font-medium text-gray-900">Phone</h3>
                            <p class="mt-1 text-gray-600">
                                <a href="tel:+1 (555) 123-4567" class="event-title hover:underline">
                                    +1 (555) 123-4567
                                </a><br>
                                <a href="tel:+1 (555) 765-4321" class="event-title hover:underline">
                                    +1 (555) 765-4321
                                </a>
                            </p>
                        </div>
                    </div>

                    <!-- Business Hours -->
                    <div class="flex items-start">
                        <div class="flex-shrink-0">
                            <svg class="h-6 w-6" style="color: var(--ev-primary);" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div class="ml-4">
                            <h3 class="text-lg font-medium text-gray-900">Business Hours</h3>
                            <p class="mt-1 text-gray-600">
                                Monday - Friday: 9:00 AM - 6:00 PM<br>
                                Saturday: 10:00 AM - 4:00 PM<br>
                                Sunday: Closed
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Contact Form -->
        <div class="md:col-span-2">
            <div class="event-panel rounded-2xl p-6">
                <h2 class="text-2xl font-bold text-gray-900 mb-6">Send us a Message</h2>
                @php
                    $contactUser = auth()->user();
                    $isLoggedIn = (bool) $contactUser;
                    $firstName = old('first_name', $contactUser->first_name ?? '');
                    $lastName = old('last_name', $contactUser->last_name ?? '');
                    $email = old('email', $contactUser->email ?? '');
                    $phone = old('phone', $contactUser->phone ?? '');
                @endphp

                @if($isLoggedIn)
                    <div class="mb-4 rounded-lg px-4 py-3 text-sm" style="border:1px solid var(--ev-border); background: var(--ev-surface-soft); color: var(--ev-text-body);">
                        Your contact details are auto-filled from your account. You can focus on subject and message.
                    </div>
                @endif

                <form action="#" method="POST" class="space-y-6">
                    @csrf
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">First Name *</label>
                            <input type="text" name="first_name" value="{{ $firstName }}" required {{ $isLoggedIn ? 'readonly' : '' }}
                                   class="event-soft w-full rounded-lg border focus:ring-2 transition">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Last Name *</label>
                            <input type="text" name="last_name" value="{{ $lastName }}" required {{ $isLoggedIn ? 'readonly' : '' }}
                                   class="event-soft w-full rounded-lg border focus:ring-2 transition">
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Email *</label>
                        <input type="email" name="email" value="{{ $email }}" required {{ $isLoggedIn ? 'readonly' : '' }}
                               class="event-soft w-full rounded-lg border focus:ring-2 transition">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Phone</label>
                        <input type="text" name="phone" value="{{ $phone }}" {{ $isLoggedIn ? 'readonly' : '' }}
                               class="event-soft w-full rounded-lg border focus:ring-2 transition">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Subject *</label>
                        <input type="text" name="subject" value="{{ old('subject') }}" required
                               class="event-soft w-full rounded-lg border focus:ring-2 transition">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Message *</label>
                        <textarea name="message" rows="5" required
                                  class="event-soft w-full rounded-lg border focus:ring-2 transition">{{ old('message') }}</textarea>
                    </div>

                    <div>
                        <button type="submit" 
                                class="event-btn-primary w-full font-medium py-3 px-4 rounded-lg transition">
                            Send Message
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Map Section -->
<div class="py-16" style="background: linear-gradient(180deg, color-mix(in srgb, var(--ev-surface-soft) 74%, transparent), transparent);">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <h2 class="text-3xl font-bold text-gray-900 text-center mb-8">Find Us</h2>
        <div class="event-panel h-96 rounded-2xl overflow-hidden">
            <iframe
                title="EventFlow office location map"
                src="https://www.openstreetmap.org/export/embed.html?bbox=38.7640%2C8.9700%2C38.8040%2C8.9980&amp;layer=mapnik&amp;marker=8.9840%2C38.7840"
                class="h-full w-full border-0"
                loading="lazy"
                referrerpolicy="no-referrer-when-downgrade"
            ></iframe>
        </div>
        <div class="mt-3 text-center">
            <a
                href="https://www.openstreetmap.org/?mlat=8.9840&amp;mlon=38.7840#map=16/8.9840/38.7840"
                target="_blank"
                rel="noopener noreferrer"
                class="event-title text-sm font-medium hover:underline"
            >
                Open larger map
            </a>
        </div>
    </div>
</div>

<!-- FAQ Section -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
    <h2 class="text-3xl font-bold text-gray-900 text-center mb-12">Frequently Asked Questions</h2>
    
    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
        <div>
            <h3 class="text-lg font-semibold text-gray-900 mb-2">How do I create an event?</h3>
            <p class="text-gray-600">Simply sign up for an account, click on "Create Event" in your dashboard, and follow the step-by-step process.</p>
        </div>
        
        <div>
            <h3 class="text-lg font-semibold text-gray-900 mb-2">What payment methods do you accept?</h3>
            <p class="text-gray-600">We accept all major credit cards, PayPal, and bank transfers for enterprise customers.</p>
        </div>
        
        <div>
            <h3 class="text-lg font-semibold text-gray-900 mb-2">Can I get a refund?</h3>
            <p class="text-gray-600">Refund policies vary by event. Please check the specific event's terms or contact the organizer.</p>
        </div>
        
        <div>
            <h3 class="text-lg font-semibold text-gray-900 mb-2">How do I contact support?</h3>
            <p class="text-gray-600">You can reach us through this contact form, email us at support@eventflow.com, or call during business hours.</p>
        </div>
    </div>
</div>
@endsection
