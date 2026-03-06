<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EventFlow - @yield('title', 'Discover Amazing Events')</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    @include('layouts.partials.theme-init')
    <style>
        :root {
            --ev-bg: #f3f7fb;
            --ev-surface: #ffffff;
            --ev-surface-soft: #e9f3ff;
            --ev-text-strong: #0b2239;
            --ev-text-body: #254462;
            --ev-text-muted: #5f7892;
            --ev-border: #cfe0f5;
            --ev-primary: #0f4c81;
            --ev-primary-2: #0b6ca8;
            --ev-accent: #0ea5a6;
            --ev-highlight: #f59e0b;
            --ev-shadow: 0 14px 34px rgba(15, 76, 129, 0.14);
        }

        html[data-theme="dark"] {
            --ev-bg: #4c5a6b;
            --ev-surface: #5c697a;
            --ev-surface-soft: #667489;
            --ev-text-strong: #f8fafc;
            --ev-text-body: #e6eef7;
            --ev-text-muted: #ccdae7;
            --ev-border: #8595a8;
            --ev-primary: #9ed0ff;
            --ev-primary-2: #85e3d8;
            --ev-accent: #f6c96a;
            --ev-highlight: #ffd88a;
            --ev-shadow: 0 14px 26px rgba(30, 41, 59, 0.26);
        }

        body {
            background: var(--ev-bg);
            color: var(--ev-text-body);
        }

        .event-shell {
            background:
                radial-gradient(circle at 9% 11%, rgba(14, 165, 166, 0.12), transparent 43%),
                radial-gradient(circle at 86% 9%, rgba(15, 76, 129, 0.12), transparent 48%);
        }

        .event-panel {
            background: var(--ev-surface);
            border: 1px solid var(--ev-border);
            box-shadow: var(--ev-shadow);
        }

        .event-soft {
            background: var(--ev-surface-soft);
            border-color: var(--ev-border);
        }

        .event-title {
            color: var(--ev-text-strong);
        }

        .event-muted {
            color: var(--ev-text-muted);
        }

        .event-btn-primary {
            background: linear-gradient(135deg, var(--ev-primary), var(--ev-primary-2));
            color: #fff !important;
            border: 0;
            box-shadow: 0 8px 18px rgba(11, 108, 168, 0.28);
        }

        .event-btn-primary:hover {
            filter: brightness(1.06);
            transform: translateY(-1px);
        }

        .event-btn-ghost {
            background: var(--ev-surface);
            color: var(--ev-text-body) !important;
            border: 1px solid var(--ev-border);
        }

        .event-chip {
            background: rgba(11, 108, 168, 0.12);
            color: var(--ev-primary-2);
            border: 1px solid rgba(11, 108, 168, 0.25);
        }

        html[data-theme="dark"] .event-chip {
            background: rgba(191, 219, 254, 0.18);
            color: #eaf3ff;
            border-color: rgba(191, 219, 254, 0.34);
        }

        .hero-gradient {
            background: linear-gradient(130deg, #0f4c81 0%, #0ea5a6 58%, #f59e0b 100%);
        }

        .event-nav-link {
            color: var(--ev-text-body);
            transition: all 0.2s ease;
        }

        .event-nav-link:hover {
            color: var(--ev-primary);
            background: var(--ev-surface-soft);
        }

        .event-float-in {
            animation: eventFloatIn 0.65s ease both;
        }

        @keyframes eventFloatIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>
<body class="font-sans antialiased event-shell">
    <!-- Navigation -->
    <nav class="event-glass shadow-lg sticky top-0 z-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex items-center">
                <a href="{{ route('home') }}" class="flex items-center space-x-2">
                    <span class="text-2xl font-bold event-gradient-title">
                        EventFlow
                    </span>
                </a>
            </div>
            
            <div class="flex items-center space-x-4">
                @include('layouts.partials.theme-toggle')
                <a href="{{ route('home') }}" class="event-nav-link px-3 py-2 rounded-md text-sm font-medium">
                    Home
                </a>
                <a href="{{ route('events.index') }}#events-list" class="event-nav-link px-3 py-2 rounded-md text-sm font-medium">
                    Events
                </a>
                <a href="{{ route('about') }}" class="event-nav-link px-3 py-2 rounded-md text-sm font-medium">
                    About Us
                </a>
                
                @auth
                    <!-- User is logged in -->
                    <div class="relative" x-data="{ open: false }">
                        <button @click="open = !open" class="flex items-center space-x-2 event-nav-link px-2 py-1 rounded-md">
                            <span>{{ auth()->user()->full_name ?? auth()->user()->name ?? auth()->user()->email }}</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </button>
                        <div x-show="open" @click.away="open = false" class="absolute right-0 mt-2 w-52 event-panel rounded-md shadow-lg py-1 z-50 event-float-in">
                            <a href="{{ route('profile.show') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Profile</a>
                            <a href="{{ route('attendee.front.account.dashboard') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Attendee Dashboard</a>
                            <a href="{{ route('attendee.front.account.bookings') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Attendee Bookings</a>
                            <a href="{{ route('events.my-bookings') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">My Bookings</a>
                            
                            @can('create', App\Modules\Events\Models\Event::class)
                                <a href="{{ route('events.create') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Create Event</a>
                            @endcan
                            @if(auth()->user()?->hasRole('admin') || auth()->user()?->hasRole('super-admin'))
                                <a href="{{ route('admin.attendee.dashboard') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Attendee Admin</a>
                            @endif
                            
                            <a href="{{ route('attendee.dashboard') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Dashboard</a>
                            
                            <!-- Logout Form with JavaScript fallback -->
                            <form method="POST" action="{{ route('logout') }}" id="logout-form" style="display: none;">
                                @csrf
                            </form>
                            <a href="#" onclick="event.preventDefault(); document.getElementById('logout-form').submit();" 
                               class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                    Logout
                            </a>
                        </div>
                    </div>
                @else
                    <!-- User is not logged in -->
                    <a href="{{ route('login') }}" class="event-nav-link px-3 py-2 rounded-md text-sm font-medium">
                        Login
                    </a>
                    <a href="{{ route('register.form') }}" class="event-btn-primary px-4 py-2 rounded-lg text-sm font-medium transition duration-150">
                        Sign Up
                    </a>
                @endauth
            </div>
        </div>
    </div>
</nav>

    <!-- Main Content -->
    <main>
        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="event-panel mt-16 py-12 border-t">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                <div class="col-span-1 md:col-span-2">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">EventFlow</h3>
                    <p class="text-gray-600 mb-4">
                        Discover and book the best events in your city. From workshops to conferences, 
                        we bring amazing experiences to you.
                    </p>
                    <div class="flex space-x-4">
                        <a href="#" class="text-gray-400 hover:text-gray-500">
                            <span class="sr-only">Facebook</span>
                            <svg class="h-6 w-6" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M22 12c0-5.523-4.477-10-10-10S2 6.477 2 12c0 4.991 3.657 9.128 8.438 9.878v-6.987h-2.54V12h2.54V9.797c0-2.506 1.492-3.89 3.777-3.89 1.094 0 2.238.195 2.238.195v2.46h-1.26c-1.243 0-1.63.771-1.63 1.562V12h2.773l-.443 2.89h-2.33v6.988C18.343 21.128 22 16.991 22 12z"/>
                            </svg>
                        </a>
                        <a href="#" class="text-gray-400 hover:text-gray-500">
                            <span class="sr-only">Twitter</span>
                            <svg class="h-6 w-6" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M8.29 20.251c7.547 0 11.675-6.253 11.675-11.675 0-.178 0-.355-.012-.53A8.348 8.348 0 0022 5.92a8.19 8.19 0 01-2.357.646 4.118 4.118 0 001.804-2.27 8.224 8.224 0 01-2.605.996 4.107 4.107 0 00-6.993 3.743 11.65 11.65 0 01-8.457-4.287 4.106 4.106 0 001.27 5.477A4.072 4.072 0 012.8 9.713v.052a4.105 4.105 0 003.292 4.022 4.095 4.095 0 01-1.853.07 4.108 4.108 0 003.834 2.85A8.233 8.233 0 012 18.407a11.616 11.616 0 006.29 1.84"/>
                            </svg>
                        </a>
                        <a href="#" class="text-gray-400 hover:text-gray-500">
                            <span class="sr-only">Instagram</span>
                            <svg class="h-6 w-6" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zM5.838 12a6.162 6.162 0 1112.324 0 6.162 6.162 0 01-12.324 0zM12 16a4 4 0 110-8 4 4 0 010 8zm4.965-10.405a1.44 1.44 0 112.881.001 1.44 1.44 0 01-2.881-.001z"/>
                            </svg>
                        </a>
                    </div>
                </div>
                <div>
                    <h4 class="text-sm font-semibold text-gray-900 uppercase tracking-wider mb-4">Quick Links</h4>
                    <ul class="space-y-2">
                        <li><a href="{{ route('home') }}" class="text-gray-600 hover:text-gray-900 text-sm">Home</a></li>
                        <li><a href="{{ route('events.index') }}#events-list" class="text-gray-600 hover:text-gray-900 text-sm">Events</a></li>
                        <li><a href="{{ route('about') }}" class="text-gray-600 hover:text-gray-900 text-sm">About Us</a></li>
                        <li><a href="{{ route('contact') }}" class="text-gray-600 hover:text-gray-900 text-sm">Contact</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="text-sm font-semibold text-gray-900 uppercase tracking-wider mb-4">Legal</h4>
                    <ul class="space-y-2">
                        <li><a href="{{ route('privacy') }}" class="text-gray-600 hover:text-gray-900 text-sm">Privacy Policy</a></li>
                        <li><a href="{{ route('terms') }}" class="text-gray-600 hover:text-gray-900 text-sm">Terms of Service</a></li>
                        <li><a href="{{ route('cookies') }}" class="text-gray-600 hover:text-gray-900 text-sm">Cookie Policy</a></li>
                    </ul>
                </div>
            </div>
            <div class="mt-8 pt-8 border-t text-center">
                <p class="text-sm text-gray-500">
                    &copy; {{ date('Y') }} EventFlow. All rights reserved.
                </p>
            </div>
        </div>
    </footer>
</body>
</html>
