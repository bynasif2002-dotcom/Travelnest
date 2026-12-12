<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Foundation\Http\Middleware\PreventRequestsDuringMaintenance as Middleware;
use Symfony\Component\HttpFoundation\Response;

class PreventRequestsDuringMaintenance extends Middleware
{
    /**
     * The URIs that should be reachable while maintenance mode is enabled.
     *
     * @var array<int, string>
     */
    protected $except = [
        'admin',
        'admin/*',
        'health',
        'super-admin',
        'super-admin/*',
        'payment/success',
        'payment/fail',
        'payment/cancel',
        'payment/ipn',
    ];

    public function handle($request, Closure $next)
    {
        if (
            getSetting('maintenance_mode', '0') === '1'
            && !$request->is(...$this->except)
        ) {
            return response()->view('maintenance', [], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        return parent::handle($request, $next);
    }
}
