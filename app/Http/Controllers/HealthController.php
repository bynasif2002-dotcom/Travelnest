<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        try {
            DB::connection()->getPdo();

            $cacheKey = 'health_check';
            Cache::store()->put($cacheKey, true, 5);
            if (Cache::store()->get($cacheKey) !== true) {
                throw new \RuntimeException('Cache health check failed.');
            }

            return response()->json(['status' => 'ok']);
        } catch (Throwable $exception) {
            Log::warning('Health check failed.', [
                'exception' => $exception,
            ]);

            return response()->json(['status' => 'unavailable'], 503);
        }
    }
}
