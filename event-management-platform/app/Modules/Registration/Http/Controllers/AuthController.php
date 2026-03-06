<?php

namespace App\Modules\Registration\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Registration\Models\User;
use App\Modules\Registration\Http\Requests\LoginRequest;
use App\Modules\Registration\Http\Requests\RegisterRequest;
use App\Modules\Registration\Services\AuthService;
use App\Modules\Registration\Notifications\WelcomeEmail;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class AuthController extends Controller
{
    protected $authService;

    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
    }

    /**
     * Show welcome page
     */
    public function showWelcome()
    {
        return view('registration::welcome');
    }

    /**
     * Show login form
     */
    public function showLoginForm()
    {
        return view('registration::login');
    }

    /**
     * Handle login request
     */
    public function login(LoginRequest $request)
    {
        $credentials = $request->only('login', 'password');
        $remember = $request->boolean('remember');

        // Determine if login is email or username
        $field = filter_var($credentials['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        $attempt = Auth::attempt([
            $field => $credentials['login'],
            'password' => $credentials['password']
        ], $remember);

        if ($attempt) {
            $user = Auth::user();
            $userType = str_replace('-', '_', strtolower(trim((string) $user->user_type)));

            // Keep role-based middleware in sync with legacy/admin user_type records.
            $this->ensureAdminRoleAccess($user);
            
            // Check if user is a creator and not approved
            if ($user->isEventCreator() && !$user->is_approved) {
                Auth::logout();
                return redirect()->route('creator.pending')
                    ->with('info', 'Your creator account is pending approval. You will be able to login once approved.');
            }

            $request->session()->regenerate();

            // Update last login info
            if (method_exists($user, 'updateLastLogin')) {
                $user->updateLastLogin();
            }

            // Redirect based on roles first to avoid stale intended URLs
            if ($user->hasAnyRole(['super-admin', 'superadmin', 'admin']) || in_array($userType, ['admin', 'super-admin', 'superadmin'], true)) {
                return redirect()->route('admin.dashboard')
                    ->with('success', 'Welcome back, ' . $user->first_name . '!');
            }

            if ($user->isEventCreator()) {
                return redirect()->route('creator.dashboard')
                    ->with('success', 'Welcome back, ' . $user->first_name . '!');
            }

            return redirect()->intended(route('events.index'))
                ->with('success', 'Welcome back, ' . $user->first_name . '!');
        }

        return back()->withErrors([
            'login' => 'The provided credentials do not match our records.',
        ])->onlyInput('login');
    }

    /**
     * Show registration form
     */
    public function showRegisterForm()
    {
        return view('registration::register');
    }

    /**
     * Show forgot password form
     */
    public function showForgotPassword()
    {
        return view('registration::forgot-password');
    }

    /**
     * Send password reset link to email
     */
    public function sendResetLink(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $status = Password::sendResetLink($request->only('email'));

        if ($status === Password::RESET_LINK_SENT) {
            return back()->with('status', __($status));
        }

        return back()->withErrors([
            'email' => __($status),
        ])->onlyInput('email');
    }

    /**
     * Show reset password form
     */
    public function showResetForm(Request $request, string $token)
    {
        return view('registration::reset-password', [
            'token' => $token,
            'email' => $request->email,
        ]);
    }

    /**
     * Reset user password
     */
    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', \Illuminate\Validation\Rules\Password::defaults()],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')
                ->with('status', 'Your password has been reset successfully!');
        }

        return back()->withErrors([
            'email' => __($status),
        ])->onlyInput('email');
    }

    /**
     * Handle registration request
     */
    public function register(RegisterRequest $request)
    {
        try {
            // Log the incoming request data for debugging
            Log::info('Registration attempt started', ['user_type' => $request->user_type]);

            // Prepare user data
            $userData = [
                'first_name' => $request->first_name,
                'last_name' => $request->last_name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'user_type' => $request->user_type,
                'is_active' => true,
            ];

            // Generate unique username from first and last name
            $baseUsername = strtolower($request->first_name . '.' . $request->last_name);
            $username = $baseUsername;
            $counter = 1;
            
            while (User::where('username', $username)->exists()) {
                $username = $baseUsername . $counter;
                $counter++;
            }
            
            $userData['username'] = $username;

            // Add optional fields if they exist
            if ($request->filled('phone')) {
                // Check if phone is unique
                if (User::where('phone', $request->phone)->exists()) {
                    return back()->with('error', 'This phone number is already registered.')
                        ->withInput();
                }
                $userData['phone'] = $request->phone;
            }

            if ($request->filled('organization_name')) {
                $userData['organization_name'] = $request->organization_name;
            }

            if ($request->filled('tax_id')) {
                // Check if tax_id is unique
                if (User::where('tax_id', $request->tax_id)->exists()) {
                    return back()->with('error', 'This Tax ID is already registered.')
                        ->withInput();
                }
                $userData['tax_id'] = $request->tax_id;
            }

            if ($request->filled('age')) {
                $userData['age'] = $request->age;
            }

            // Set approval status based on user type
            $userData['is_approved'] = ($request->user_type === 'attendee');

            // Create user
            $user = User::create($userData);
            
            Log::info('User created successfully', ['user_id' => $user->id, 'user_type' => $user->user_type]);

            // Assign role based on user type
            if ($request->user_type === 'attendee') {
                try {
                    $user->assignRole('attendee');
                } catch (\Exception $e) {
                    Log::warning('Attendee role assignment failed', ['error' => $e->getMessage(), 'user_id' => $user->id]);
                }
            } elseif ($request->user_type === 'event_creator') {
                try {
                    $user->assignRole('event-creator');
                } catch (\Exception $e) {
                    try {
                        $user->assignRole('event_creator');
                    } catch (\Exception $fallbackError) {
                        Log::warning('Creator role assignment failed', [
                            'error' => $fallbackError->getMessage(),
                            'user_id' => $user->id
                        ]);
                    }
                }
            }

            // Send welcome email (optional - may fail if mail not configured)
            try {
                $user->notify(new WelcomeEmail($user));
            } catch (\Exception $e) {
                Log::warning('Welcome email failed', ['error' => $e->getMessage()]);
            }

            // Handle redirect based on user type
            if ($request->user_type === 'event_creator') {
                Log::info('Redirecting creator to pending page', ['user_id' => $user->id]);
                
                // IMPORTANT: Do NOT log in creators
                // Just redirect to pending page with success message
                return redirect()->route('creator.pending')
                    ->with('success', 'Registration successful! Your creator account is pending approval. You will receive an email once approved.');
            }

            // For attendees - log them in and redirect to home
            Auth::login($user);
            Log::info('Attendee logged in', ['user_id' => $user->id]);

            // Log activity if available
            if (function_exists('activity')) {
                activity()
                    ->performedOn($user)
                    ->withProperties([
                        'ip' => $request->ip(),
                        'user_type' => $request->user_type
                    ])
                    ->log('User registered');
            }

            return redirect()->route('home')
                ->with('success', 'Registration successful! Welcome ' . $user->first_name . '!');

        } catch (\Exception $e) {
            Log::error('Registration failed', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return back()->with('error', 'Registration failed: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Handle logout
     */
    public function logout(Request $request)
    {
        $user = Auth::user();

        if ($user && function_exists('activity')) {
            activity()
                ->performedOn($user)
                ->log('User logged out');
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')
            ->with('success', 'You have been logged out successfully.');
    }

    /**
     * Show email verification notice
     */
    public function showVerificationNotice()
    {
        return view('registration::verify-email-notice');
    }

    /**
     * Verify email
     */
    public function verifyEmail($id, $hash)
    {
        $user = User::findOrFail($id);

        if (!hash_equals((string) $hash, sha1($user->getEmailForVerification()))) {
            return redirect()->route('login')
                ->with('error', 'Invalid verification link.');
        }

        if ($user->hasVerifiedEmail()) {
            return redirect()->route('login')
                ->with('info', 'Email already verified.');
        }

        $user->markEmailAsVerified();

        if (function_exists('activity')) {
            activity()
                ->performedOn($user)
                ->log('Email verified');
        }

        return redirect()->route('login')
            ->with('success', 'Email verified successfully! You can now login.');
    }

    /**
     * Resend verification email
     */
    public function resendVerification(Request $request)
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->route('events.index')
                ->with('info', 'Email already verified.');
        }

        $user->sendEmailVerificationNotification();

        return back()->with('success', 'Verification email sent.');
    }

    /**
     * Ensure users marked as admin have an admin role for route middleware checks.
     */
    private function ensureAdminRoleAccess(User $user): void
    {
        $userType = strtolower(trim((string) $user->user_type));
        $isAdminType = in_array($userType, ['admin', 'super-admin', 'superadmin'], true);

        if (!$isAdminType && !$user->hasAnyRole(['admin', 'super-admin', 'superadmin'])) {
            return;
        }

        $targetRole = in_array($userType, ['super-admin', 'superadmin'], true) ? 'super-admin' : 'admin';

        try {
            $role = Role::findOrCreate($targetRole, 'web');

            if (!$user->hasRole($role->name)) {
                $user->assignRole($role->name);
            }

            $permissions = Permission::query()
                ->where('guard_name', 'web')
                ->pluck('name');

            if ($permissions->isNotEmpty()) {
                $role->syncPermissions($permissions);
            }

            $user->refresh();
        } catch (\Throwable $e) {
            Log::warning('Failed to auto-assign admin role at login', [
                'user_id' => $user->id,
                'email' => $user->email,
                'error' => $e->getMessage(),
            ]);
        }
    }
}

