<div class="event-panel rounded-xl overflow-hidden transition duration-150 hover:-translate-y-0.5">
    @php
        $cardMedia = $event->primaryMedia ?? $event->media->first();
    @endphp
    <a href="{{ route('events.show', $event) }}" class="block">
        @if($cardMedia)
            <img src="{{ $cardMedia->url }}" 
                 alt="{{ $event->title }}"
                 class="w-full h-48 object-cover">
        @else
            <div class="w-full h-48 hero-gradient flex items-center justify-center">
                <svg class="h-12 w-12 text-white opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
            </div>
        @endif
    </a>

    <div class="p-4">
        <div class="flex items-center justify-between mb-2">
            <span class="event-chip rounded-full px-2.5 py-1 text-xs font-semibold">{{ $event->category->name }}</span>
            @include('events::partials.capacity-badge', ['event' => $event])
        </div>

        <a href="{{ route('events.show', $event) }}" class="block">
            <h3 class="event-title text-lg font-semibold mb-2 hover:text-blue-600 transition">{{ $event->title }}</h3>
        </a>

        <p class="event-muted text-sm mb-4 line-clamp-2">{{ $event->short_description ?? Str::limit($event->description, 100) }}</p>

        <div class="space-y-2 text-sm event-muted">
            <div class="flex items-center">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
                <span>{{ $event->start_date->format('M d, Y · g:i A') }}</span>
            </div>
            <div class="flex items-center">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                <span>{{ $event->city }}, {{ $event->country }}</span>
            </div>
        </div>

        <div class="mt-4 pt-4 border-t border-gray-200 flex items-center justify-between">
            <span class="event-title text-xl font-bold">{{ $event->formatted_price }}</span>
            
            <a href="{{ route('events.show', $event) }}" 
               class="event-btn-primary px-4 py-2 rounded-lg text-sm font-medium transition duration-150">
                View Details
            </a>
        </div>
    </div>
</div>
