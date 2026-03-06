@extends('layouts.app')

@section('title', 'My Profile')

@section('content')
@php
    $recentActivities = \Spatie\Activitylog\Models\Activity::query()
        ->causedBy($user)
        ->latest()
        ->limit(10)
        ->get();
@endphp

<div class="space-y-6">
    <section class="rounded-xl bg-gradient-to-r from-indigo-600 to-blue-600 p-6 text-white shadow-sm">
        <div class="flex flex-wrap items-center gap-4">
            <img
                src="{{ $user->profile->avatar_url ?? asset('images/default-avatar.png') }}"
                alt="Avatar"
                class="h-20 w-20 rounded-full border-2 border-white/70 object-cover"
            >
            <div class="flex-1">
                <h1 class="text-2xl font-semibold">{{ $user->full_name }}</h1>
                <p class="text-blue-100">{{ $user->email }}</p>
            </div>
            <a href="{{ route('profile.edit') }}" class="rounded-md bg-white px-4 py-2 text-sm font-medium text-slate-900 hover:bg-slate-100">
                Edit Profile
            </a>
        </div>
    </section>

    <section class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-xl bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Total Bookings</p>
            <p class="mt-2 text-2xl font-semibold">{{ $statistics['total_bookings'] }}</p>
        </div>
        <div class="rounded-xl bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Upcoming Events</p>
            <p class="mt-2 text-2xl font-semibold">{{ $statistics['upcoming_events'] }}</p>
        </div>
        <div class="rounded-xl bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Total Spent</p>
            <p class="mt-2 text-2xl font-semibold">${{ number_format($statistics['total_spent'], 2) }}</p>
        </div>
        <div class="rounded-xl bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Member Since</p>
            <p class="mt-2 text-2xl font-semibold">{{ $statistics['member_since'] }}</p>
        </div>
    </section>

    <section class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="rounded-xl bg-white p-5 shadow-sm">
            <h2 class="text-lg font-semibold">Personal</h2>
            <dl class="mt-4 space-y-3 text-sm">
                <div><dt class="text-slate-500">Username</dt><dd class="font-medium">{{ $user->username }}</dd></div>
                <div><dt class="text-slate-500">Age</dt><dd class="font-medium">{{ $user->age ?? 'N/A' }}</dd></div>
                <div><dt class="text-slate-500">Type</dt><dd class="font-medium">{{ $user->user_type }}</dd></div>
            </dl>
        </div>
        <div class="rounded-xl bg-white p-5 shadow-sm">
            <h2 class="text-lg font-semibold">Contact</h2>
            <dl class="mt-4 space-y-3 text-sm">
                <div><dt class="text-slate-500">Email</dt><dd class="font-medium">{{ $user->email }}</dd></div>
                <div><dt class="text-slate-500">Phone</dt><dd class="font-medium">{{ $user->profile->phone ?? 'N/A' }}</dd></div>
                <div><dt class="text-slate-500">Address</dt><dd class="font-medium">{{ $user->profile->full_address ?? 'N/A' }}</dd></div>
            </dl>
        </div>
        <div class="rounded-xl bg-white p-5 shadow-sm">
            <h2 class="text-lg font-semibold">Account</h2>
            <dl class="mt-4 space-y-3 text-sm">
                <div><dt class="text-slate-500">Status</dt><dd class="font-medium">{{ $user->is_active ? 'Active' : 'Inactive' }}</dd></div>
                <div><dt class="text-slate-500">Last Login</dt><dd class="font-medium">{{ $user->last_login_at ? $user->last_login_at->diffForHumans() : 'Never' }}</dd></div>
                <div><dt class="text-slate-500">Last IP</dt><dd class="font-medium">{{ $user->last_login_ip ?? 'N/A' }}</dd></div>
            </dl>
        </div>
    </section>

    <section class="rounded-xl bg-white p-5 shadow-sm">
        <h2 class="text-lg font-semibold">Recent Activity</h2>
        <div class="mt-4 overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-3 py-2 text-left font-medium text-slate-600">Date</th>
                        <th class="px-3 py-2 text-left font-medium text-slate-600">Action</th>
                        <th class="px-3 py-2 text-left font-medium text-slate-600">Details</th>
                        <th class="px-3 py-2 text-left font-medium text-slate-600">IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentActivities as $activity)
                        <tr>
                            <td class="px-3 py-2">{{ $activity->created_at->format('M d, Y H:i') }}</td>
                            <td class="px-3 py-2">{{ $activity->log_name }}</td>
                            <td class="px-3 py-2">{{ $activity->description }}</td>
                            <td class="px-3 py-2">{{ $activity->getExtraProperty('ip') ?? 'N/A' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-3 py-6 text-center text-slate-500">No recent activity</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
