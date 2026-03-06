<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EventFlow Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    @include('layouts.partials.theme-init')
    <style>
        [x-cloak] { display: none !important; }
        .admin-shell {
            background:
                radial-gradient(circle at 12% 14%, rgba(14, 165, 166, 0.12), transparent 40%),
                radial-gradient(circle at 88% 8%, rgba(15, 76, 129, 0.12), transparent 45%);
        }
        .admin-nav-link {
            border-bottom: 2px solid transparent;
            color: var(--text-body);
            transition: all 0.2s ease;
        }
        .admin-nav-link:hover {
            border-bottom-color: color-mix(in srgb, var(--brand-primary) 60%, transparent);
            color: var(--brand-primary);
        }
        .admin-nav-link.active {
            border-bottom-color: var(--brand-primary);
            color: var(--brand-primary);
        }
    </style>
</head>
<body class="admin-shell bg-gray-100 font-sans antialiased">
    <div class="min-h-screen flex flex-col">
        <!-- Navigation -->
        <nav class="event-glass shadow-lg border-b border-gray-200 sticky top-0 z-40">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex justify-between h-16">
                    <div class="flex">
                        <!-- Logo -->
                        <div class="flex-shrink-0 flex items-center">
                            <h1 class="text-xl font-bold text-gray-800">
                                <span class="event-gradient-title">EventFlow</span> Admin
                            </h1>
                        </div>
                        <!-- Navigation Links -->
                        <div class="hidden sm:ml-6 sm:flex sm:space-x-8">
                            @php
                                $adminUser = auth()->user();
                                $isAdminUser = $adminUser?->hasRole('admin') || $adminUser?->hasRole('super-admin') || $adminUser?->hasRole('superadmin');
                                $bookingsRoute = \Illuminate\Support\Facades\Route::has('admin.events.bookings.index')
                                    ? 'admin.events.bookings.index'
                                    : (\Illuminate\Support\Facades\Route::has('admin.attendee.bookings.index') ? 'admin.attendee.bookings.index' : null);
                                $isBookingsActive = request()->routeIs('admin.events.bookings.*') || request()->routeIs('admin.attendee.bookings.*');
                                $isVendorsActive = request()->routeIs('admin.events.vendors.*');
                                $isEventsActive = request()->routeIs('admin.events.*') && !$isBookingsActive && !$isVendorsActive;
                            @endphp
                            <a href="{{ route('admin.events.index') }}" 
                               class="admin-nav-link inline-flex items-center px-1 pt-1 text-sm font-medium {{ $isEventsActive ? 'active' : '' }}">
                                Events
                            </a>
                            @if($isAdminUser && $bookingsRoute)
                                <a href="{{ route($bookingsRoute) }}"
                                   class="admin-nav-link inline-flex items-center gap-1 px-1 pt-1 text-sm font-medium {{ $isBookingsActive ? 'active' : '' }}">
                                    <svg class="h-4 w-4 {{ $isBookingsActive ? 'text-blue-600' : 'text-gray-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                                    </svg>
                                    Bookings
                                </a>
                            @endif
                            @if($isAdminUser && \Illuminate\Support\Facades\Route::has('admin.events.bookings.waitlist'))
                                <a href="{{ route('admin.events.bookings.waitlist') }}"
                                   class="admin-nav-link inline-flex items-center gap-1 px-1 pt-1 text-sm font-medium {{ request()->routeIs('admin.events.bookings.waitlist') ? 'active' : '' }}">
                                    Waitlist
                                </a>
                            @endif
                            @if(\Illuminate\Support\Facades\Route::has('admin.events.vendors.index') && (auth()->user()?->hasRole('admin') || auth()->user()?->hasRole('super-admin') || auth()->user()?->hasRole('superadmin')))
                                <a href="{{ route('admin.events.vendors.index') }}"
                                   class="admin-nav-link inline-flex items-center px-1 pt-1 text-sm font-medium {{ $isVendorsActive ? 'active' : '' }}">
                                    Vendors
                                </a>
                            @endif
                            @if(auth()->user()?->hasRole('admin') || auth()->user()?->hasRole('super-admin'))
                                <a href="{{ route('admin.attendee.dashboard') }}"
                                   class="admin-nav-link inline-flex items-center px-1 pt-1 text-sm font-medium {{ request()->routeIs('admin.attendee.*') ? 'active' : '' }}">
                                    Attendee
                                </a>
                            @endif
                        </div>
                    </div>
                    
                    <!-- Right side - User menu -->
                    <div class="flex items-center">
                        <div class="ml-3 relative flex items-center space-x-3">
                            @include('layouts.partials.theme-toggle')
                            @php
                                $currentUser = auth()->user();
                                $initial = $currentUser ? strtoupper(substr($currentUser->first_name ?? $currentUser->email, 0, 1)) : 'A';
                            @endphp
                            <span class="text-sm text-gray-700">{{ $currentUser?->full_name ?? $currentUser?->email ?? 'Admin User' }}</span>
                            <div class="h-8 w-8 rounded-full flex items-center justify-center text-white font-semibold" style="background: linear-gradient(135deg, var(--brand-primary), var(--brand-secondary));">
                                {{ $initial }}
                            </div>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="text-sm text-red-600 hover:text-red-800 font-medium">
                                    Logout
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </nav>

        <!-- Page Content -->
        <main class="flex-1 py-8">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <!-- Success Message -->
                @if(session('success'))
                    <div class="mb-6 bg-green-100 border-l-4 border-green-500 text-green-700 p-4 rounded shadow-sm" role="alert">
                        <div class="flex items-center">
                            <svg class="h-5 w-5 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                            </svg>
                            <p>{{ session('success') }}</p>
                        </div>
                    </div>
                @endif

                <!-- Error Message -->
                @if(session('error'))
                    <div class="mb-6 bg-red-100 border-l-4 border-red-500 text-red-700 p-4 rounded shadow-sm" role="alert">
                        <div class="flex items-center">
                            <svg class="h-5 w-5 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                            </svg>
                            <p>{{ session('error') }}</p>
                        </div>
                    </div>
                @endif

                <!-- Main Content -->
                @yield('content')
            </div>
        </main>

        <!-- Footer -->
        <footer class="bg-white border-t border-gray-200 py-4">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <p class="text-center text-sm text-gray-500">
                    &copy; {{ date('Y') }} EventFlow. All rights reserved.
                </p>
            </div>
        </footer>
    </div>

    <!-- Alpine.js for interactive components (optional) -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    @stack('scripts')
</body>
</html>
