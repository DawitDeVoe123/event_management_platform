@extends('layouts.public')

@section('title', 'Discover Amazing Events')

@section('content')
<!-- Hero Section -->
<div class="hero-gradient text-white py-24 min-h-[60vh] flex items-center relative overflow-hidden" style="background: linear-gradient(120deg, rgba(15,76,129,.86), rgba(14,165,166,.8), rgba(245,158,11,.75)), url('{{ asset('images/hero.jpg') }}') center/cover no-repeat;">
    <div class="absolute inset-0 opacity-30" style="background: radial-gradient(circle at 20% 18%, rgba(255,255,255,.22), transparent 38%), radial-gradient(circle at 85% 20%, rgba(255,255,255,.14), transparent 42%);"></div>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center relative z-10">
            <h1 class="text-4xl md:text-5xl font-bold mb-4">Discover Amazing Events</h1>
            <p class="text-xl mb-8 opacity-95">Find and book the best events in your city</p>

            <!-- Search Bar -->
            <div class="max-w-2xl mx-auto">
                <form method="GET" action="{{ route('events.index') }}" class="flex gap-2 event-glass p-2 rounded-2xl">
                    <input type="text"
                           name="search"
                           value="{{ request('search') }}"
                           placeholder="Search events by title, description, or location..."
                           class="flex-1 px-4 py-3 rounded-lg text-gray-900 placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <button type="submit"
                            class="event-btn-primary px-6 py-3 rounded-lg font-medium transition duration-150">
                        Search
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="max-w-7xl mx-auto scroll-mt-24 px-4 sm:px-6 lg:px-8 py-12" id="events-list">
    @auth
        @php
            $profile = auth()->user()->profile;
            $avatar = $profile?->avatar_url ?? asset('images/default-avatar.png');
        @endphp

        <section class="event-panel mb-8 rounded-2xl p-5">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-4">
                    <img src="{{ $avatar }}" alt="Profile avatar" class="h-16 w-16 rounded-full object-cover ring-2 ring-blue-100">
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('profile.show') }}" class="event-btn-primary rounded-lg px-4 py-2 text-sm font-medium">View Profile</a>
                    <a href="{{ route('profile.edit') }}" class="event-btn-ghost rounded-lg px-4 py-2 text-sm font-medium">Edit Profile</a>
                    <a href="{{ route('attendee.dashboard') }}" class="event-btn-primary rounded-lg px-4 py-2 text-sm font-medium">Dashboard</a>
                </div>
            </div>
        </section>
    @endauth

    <!-- Filters -->
    @include('events::partials.filters', ['categories' => $categories])

    <!-- Events Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse($events as $event)
            @include('events::partials.event-card', ['event' => $event])
        @empty
            <div class="col-span-full text-center py-12">
                <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
                <h3 class="event-title mt-2 text-sm font-medium">No events found</h3>
                <p class="event-muted mt-1 text-sm">Try adjusting your search or filter criteria.</p>
            </div>
        @endforelse
    </div>

    <!-- Pagination -->
    <div class="mt-8">
        {{ $events->links() }}
    </div>
</div>
@endsection

