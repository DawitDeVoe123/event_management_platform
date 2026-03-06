@extends('layouts.admin')

@section('title', isset($title) ? $title . ' - Attendee Module' : 'Attendee Module')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h1 class="text-2xl font-bold text-gray-900">@yield('page-title', 'Attendee Management')</h1>
            <nav class="text-sm text-gray-600">
                <ol class="flex items-center gap-2">
                    <li><a href="{{ route('admin.dashboard') }}" class="hover:text-blue-600">Dashboard</a></li>
                    <li>/</li>
                    <li><a href="{{ route('admin.attendee.dashboard') }}" class="hover:text-blue-600">Attendee</a></li>
                    @yield('breadcrumb')
                </ol>
            </nav>
        </div>

        @if(session('success'))
            <div class="rounded-md border border-green-200 bg-green-50 px-4 py-3 text-green-700">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-red-700">
                {{ session('error') }}
            </div>
        @endif

        @yield('attendee-content')
    </div>
@endsection

@push('scripts')
    @stack('attendee-scripts')
@endpush
