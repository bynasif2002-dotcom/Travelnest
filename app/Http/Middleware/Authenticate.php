<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;

class Authenticate extends Middleware
{
    /**
     * Get the path the user should be redirected to when they are not authenticated.
     */
    protected function redirectTo(Request $request): ?string
    {
        if ($request->expectsJson()) {
            return null;
        }

        if ($request->is('super-admin*')) {
            return route('super-admin.login');
        }

        // Send agency traffic to the agency login screen.
        if ($request->is('agency*')) {
            return route('agency.login');
        }

        return route('login');
    }
}
