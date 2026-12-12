<?php

namespace App\Http\Middleware;

use App\Services\RuntimeSettings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApplyRuntimeSettings
{
    public function handle(Request $request, Closure $next): Response
    {
        app(RuntimeSettings::class)->apply();

        return $next($request);
    }
}
