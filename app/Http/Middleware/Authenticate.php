<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;

class Authenticate extends Middleware
{
    /**
     * Get the path the user should be redirected to when they are not authenticated.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return string|null
     */
    protected function redirectTo($request)
    {
        if ($request->expectsJson()) {
            return null;
        }

        // Clinic dashboard
        if ($request->is('home') || $request->is('subscription*')) {
            return route('ClinicLogin');
        }

        // Admin panel protected routes
        return route('login');
    }
}
