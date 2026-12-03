<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Allows only the Super Admin (users.role_id = 1).
 * Used for the new Plan and Subscription management screens.
 */
class IsSuperAdmin
{
    public function handle(Request $request, Closure $next)
    {
        if (Auth::check() && (int) Auth::user()->role_id === 1) {
            return $next($request);
        }

        return redirect()->route('home')->with('error', 'You do not have Super Admin access.');
    }
}
