@extends('layouts.app')

@section('title', 'Edit Profile')

@section('content')
<div class="mx-auto max-w-5xl space-y-6">
    <div class="rounded-xl bg-white p-6 shadow-sm">
        <h1 class="text-2xl font-semibold">Edit Profile</h1>
        <p class="mt-1 text-sm text-slate-500">Update your personal and contact information.</p>
    </div>

    <form action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @method('PUT')

        <section class="rounded-xl bg-white p-6 shadow-sm">
            <div class="mb-6 flex items-center gap-4">
                <div class="relative">
                    <img src="{{ $user->profile->avatar_url ?? asset('images/default-avatar.png') }}"
                         id="avatarPreview"
                         alt="Avatar"
                         class="h-24 w-24 rounded-full object-cover ring-2 ring-slate-200">
                    <label for="avatar" class="absolute -bottom-1 -right-1 cursor-pointer rounded-full bg-blue-600 px-2 py-1 text-xs font-medium text-white hover:bg-blue-700">
                        Change
                    </label>
                </div>
                <div>
                    <p class="text-sm text-slate-600">Upload JPG/PNG up to 2MB.</p>
                    <input type="file" name="avatar" id="avatar" class="mt-2 block text-sm text-slate-700 file:mr-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:font-medium hover:file:bg-slate-200" accept="image/*">
                </div>
            </div>

            <h2 class="mb-3 text-lg font-semibold">Personal Information</h2>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label for="first_name" class="mb-1 block text-sm font-medium text-slate-700">First Name</label>
                    <input id="first_name" name="first_name" type="text" value="{{ old('first_name', $user->first_name) }}" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                    @error('first_name')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="last_name" class="mb-1 block text-sm font-medium text-slate-700">Last Name</label>
                    <input id="last_name" name="last_name" type="text" value="{{ old('last_name', $user->last_name) }}" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                    @error('last_name')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="email" class="mb-1 block text-sm font-medium text-slate-700">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                    @error('email')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="username" class="mb-1 block text-sm font-medium text-slate-700">Username</label>
                    <input id="username" name="username" type="text" value="{{ old('username', $user->username) }}" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                    @error('username')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
            </div>
        </section>

        <section class="rounded-xl bg-white p-6 shadow-sm">
            <h2 class="mb-3 text-lg font-semibold">Contact Information</h2>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label for="phone" class="mb-1 block text-sm font-medium text-slate-700">Phone</label>
                    <input id="phone" name="phone" type="text" value="{{ old('phone', $user->profile->phone) }}" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                    @error('phone')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="country" class="mb-1 block text-sm font-medium text-slate-700">Country</label>
                    <select id="country" name="country" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                        <option value="">Select Country</option>
                        @foreach(['US' => 'United States', 'CA' => 'Canada', 'UK' => 'United Kingdom'] as $code => $name)
                            <option value="{{ $code }}" {{ old('country', $user->profile->country) == $code ? 'selected' : '' }}>{{ $name }}</option>
                        @endforeach
                    </select>
                    @error('country')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="mt-4 space-y-4">
                <div>
                    <label for="address_line1" class="mb-1 block text-sm font-medium text-slate-700">Address Line 1</label>
                    <input id="address_line1" name="address_line1" type="text" value="{{ old('address_line1', $user->profile->address_line1) }}" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                </div>
                <div>
                    <label for="address_line2" class="mb-1 block text-sm font-medium text-slate-700">Address Line 2</label>
                    <input id="address_line2" name="address_line2" type="text" value="{{ old('address_line2', $user->profile->address_line2) }}" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                </div>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div>
                        <label for="city" class="mb-1 block text-sm font-medium text-slate-700">City</label>
                        <input id="city" name="city" type="text" value="{{ old('city', $user->profile->city) }}" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="state" class="mb-1 block text-sm font-medium text-slate-700">State</label>
                        <input id="state" name="state" type="text" value="{{ old('state', $user->profile->state) }}" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="postal_code" class="mb-1 block text-sm font-medium text-slate-700">Postal Code</label>
                        <input id="postal_code" name="postal_code" type="text" value="{{ old('postal_code', $user->profile->postal_code) }}" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <div>
                    <label for="bio" class="mb-1 block text-sm font-medium text-slate-700">Bio</label>
                    <textarea id="bio" name="bio" rows="3" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">{{ old('bio', $user->profile->bio) }}</textarea>
                </div>
            </div>
        </section>

        @if($user->isEventCreator())
            <section class="rounded-xl bg-white p-6 shadow-sm">
                <h2 class="mb-3 text-lg font-semibold">Business Information</h2>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label for="organization_name" class="mb-1 block text-sm font-medium text-slate-700">Organization Name</label>
                        <input id="organization_name" name="organization_name" type="text" value="{{ old('organization_name', $user->organization_name) }}" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="tax_id" class="mb-1 block text-sm font-medium text-slate-700">Tax ID</label>
                        <input id="tax_id" name="tax_id" type="text" value="{{ old('tax_id', $user->tax_id) }}" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
            </section>
        @endif

        <div class="flex items-center justify-between">
            <a href="{{ route('profile.show') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Cancel</a>
            <button type="submit" class="rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">Save Changes</button>
        </div>
    </form>

    <section class="rounded-xl border border-amber-200 bg-amber-50 p-6">
        <h2 class="text-lg font-semibold text-amber-900">Danger Zone</h2>

        <form action="{{ route('profile.password') }}" method="POST" class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-4">
            @csrf
            @method('PUT')
            <input type="password" name="current_password" placeholder="Current Password" class="rounded-md border border-amber-300 px-3 py-2 text-sm">
            <input type="password" name="new_password" placeholder="New Password" class="rounded-md border border-amber-300 px-3 py-2 text-sm">
            <input type="password" name="new_password_confirmation" placeholder="Confirm Password" class="rounded-md border border-amber-300 px-3 py-2 text-sm">
            <button type="submit" class="rounded-md bg-amber-600 px-4 py-2 text-sm font-medium text-white hover:bg-amber-700">Update Password</button>
        </form>

        <form action="{{ route('profile.destroy') }}" method="POST" class="mt-4 flex flex-wrap items-center gap-3">
            @csrf
            @method('DELETE')
            <input type="password" name="password" required placeholder="Confirm password to delete account" class="rounded-md border border-rose-300 px-3 py-2 text-sm">
            <button type="submit" class="rounded-md bg-rose-600 px-4 py-2 text-sm font-medium text-white hover:bg-rose-700">Delete Account</button>
        </form>
    </section>
</div>
@endsection

@push('scripts')
<script>
document.getElementById('avatar')?.addEventListener('change', function (e) {
    const file = e.target.files?.[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = function (event) {
        const img = document.getElementById('avatarPreview');
        if (img) img.src = event.target.result;
    };
    reader.readAsDataURL(file);
});
</script>
@endpush
