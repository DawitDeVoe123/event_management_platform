<?php

namespace App\Modules\Events\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @param  mixed  ...$roles
     * @return mixed
     */
    public function handle(Request $request, Closure $next, ...$roles)
    {
        // Check if user is authenticated
        if (!auth()->check()) {
            return redirect()->route('login.form')->with('error', 'Please login first.');
        }

        $user = auth()->user();

        // Check if user has any of the required roles
        foreach ($roles as $role) {
            // Check using user_type field (from registration module)
            if (isset($user->user_type) && $user->user_type === $role) {
                return $next($request);
            }
            
            // Check using Spatie roles if available
            if (method_exists($user, 'hasRole') && $user->hasRole($role)) {
                return $next($request);
            }
        }

        // If no role matches, return unauthorized
        abort(403, 'Unauthorized access. You need ' . implode(' or ', $roles) . ' privileges.');
    }
}