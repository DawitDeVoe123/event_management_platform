<?php

namespace App\Modules\Registration\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ApprovedCreatorMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        if (!auth()->check()) {
            return redirect()->route('login')
                ->with('error', 'Please login to access creator dashboard.');
        }

        $user = auth()->user();

        // If user is not a creator, redirect to home
        if (!$user->isEventCreator()) {
            return redirect()->route('home')
                ->with('error', 'Access denied. Creator only area.');
        }

        // If creator is not approved, redirect to pending page
        if (!$user->is_approved) {
            return redirect()->route('creator.pending')
                ->with('info', 'Your creator account is pending approval. You will be notified once approved.');
        }

        return $next($request);
    }
}
