<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Throwable;

class DeploymentCheck extends Command
{
    protected $signature = 'travelnest:deploy-check';

    protected $description = 'Verify production deployment readiness';

    public function handle(): int
    {
        $failures = [];

        $this->check('APP_KEY configured', filled(config('app.key')), $failures);
        $this->check('Production environment', config('app.env') === 'production', $failures);
        $this->check('Debug disabled', config('app.debug') === false, $failures);
        $this->check('HTTPS application URL', str_starts_with((string) config('app.url'), 'https://'), $failures);
        $this->check('Secure session cookie', config('session.secure') === true, $failures);
        $this->check('Storage directory writable', is_writable(storage_path()), $failures);
        $this->check('Log directory writable', is_writable(storage_path('logs')), $failures);
        $this->check('Routes loaded', Route::getRoutes()->count() > 0, $failures);

        try {
            DB::connection()->getPdo();
            $this->info('PASS: Database connection');
        } catch (Throwable $exception) {
            $failures[] = 'Database connection';
            $this->error('FAIL: Database connection - ' . $exception->getMessage());
        }

        try {
            $key = 'travelnest_deploy_check';
            Cache::store()->put($key, true, 5);
            $cacheReady = Cache::store()->get($key) === true;
            Cache::store()->forget($key);
            $this->check('Cache read/write', $cacheReady, $failures);
        } catch (Throwable $exception) {
            $failures[] = 'Cache read/write';
            $this->error('FAIL: Cache read/write - ' . $exception->getMessage());
        }

        $this->line('Config cache: ' . (
            is_file(base_path('bootstrap/cache/config.php')) ? 'present' : 'not present'
        ));
        $this->line('Route cache: ' . (
            is_file(base_path('bootstrap/cache/routes-v7.php')) ? 'present' : 'not present'
        ));

        if ($failures) {
            $this->error('Deployment readiness checks failed: ' . implode(', ', $failures));
            return self::FAILURE;
        }

        $this->info('Deployment readiness checks passed.');
        return self::SUCCESS;
    }

    private function check(string $label, bool $passed, array &$failures): void
    {
        if ($passed) {
            $this->info("PASS: {$label}");
            return;
        }

        $failures[] = $label;
        $this->error("FAIL: {$label}");
    }
}
