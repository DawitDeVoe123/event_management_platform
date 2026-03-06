@extends('layouts.app')

@section('title', 'My Profile')

@section('content')
<div class="grid grid-cols-1 gap-6 md:grid-cols-4">
    <aside class="md:col-span-1">
        <div class="rounded-xl bg-white p-4 shadow-sm">
            <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-500">Account</h2>
            <nav class="space-y-1 text-sm">
                <a href="{{ route('attendee.front.account.dashboard') }}" class="block rounded-md px-3 py-2 text-slate-700 hover:bg-slate-100">Dashboard</a>
                <a href="{{ route('attendee.front.account.bookings') }}" class="block rounded-md px-3 py-2 text-slate-700 hover:bg-slate-100">My Bookings</a>
                <a href="{{ route('attendee.front.account.profile') }}" class="block rounded-md bg-blue-50 px-3 py-2 font-medium text-blue-700">Profile</a>
            </nav>
        </div>
    </aside>

    <section class="md:col-span-3">
        <div class="rounded-xl bg-white p-5 shadow-sm">
            <h1 class="text-xl font-semibold">My Profile</h1>
            <p class="mt-1 text-sm text-slate-500">Manage your basic account information.</p>

            <div class="mt-6 flex items-center gap-4">
                <img src="{{ $user->profile?->avatar_url ?? asset('images/default-avatar.png') }}" alt="Avatar" class="h-16 w-16 rounded-full object-cover ring-2 ring-blue-100">
                <div>
                    <p class="font-semibold text-slate-900">{{ $user->full_name }}</p>
                    <p class="text-sm text-slate-600">{{ $user->email }}</p>
                </div>
            </div>

            <dl class="mt-6 grid gap-4 sm:grid-cols-2">
                <div class="rounded-lg border border-slate-200 p-4">
                    <dt class="text-xs uppercase tracking-wide text-slate-500">First Name</dt>
                    <dd class="mt-1 font-medium text-slate-900">{{ $user->first_name }}</dd>
                </div>
                <div class="rounded-lg border border-slate-200 p-4">
                    <dt class="text-xs uppercase tracking-wide text-slate-500">Last Name</dt>
                    <dd class="mt-1 font-medium text-slate-900">{{ $user->last_name }}</dd>
                </div>
                <div class="rounded-lg border border-slate-200 p-4">
                    <dt class="text-xs uppercase tracking-wide text-slate-500">Email</dt>
                    <dd class="mt-1 font-medium text-slate-900">{{ $user->email }}</dd>
                </div>
                <div class="rounded-lg border border-slate-200 p-4">
                    <dt class="text-xs uppercase tracking-wide text-slate-500">Phone</dt>
                    <dd class="mt-1 font-medium text-slate-900">{{ $user->phone ?? 'Not set' }}</dd>
                </div>
            </dl>

            <div class="mt-6">
                <a href="{{ route('profile.edit') }}" class="inline-flex rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">
                    Edit Profile
                </a>
            </div>
        </div>
    </section>
</div>
@endsection
