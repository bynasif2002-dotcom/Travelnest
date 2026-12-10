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

        if (!$user?->isAdminPanelUser()) {
            return redirect('/')
                ->withErrors(['login' => 'You do not have access to the admin dashboard.'])
                ->with('show_login', true);
        }

        abort_if($user->isSuperAdmin() && $user->status !== 'active', 403);

        return $next($request);
    }
}
