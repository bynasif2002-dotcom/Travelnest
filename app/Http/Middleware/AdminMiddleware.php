<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user?->isAdminPanelUser()
            || ($user->status !== null && $user->status !== 'active')) {
            return redirect('/')
                ->withErrors(['login' => 'You do not have access to the admin dashboard.'])
                ->with('show_login', true);
        }

        return $next($request);
    }
}
