<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ProductionHealthTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_endpoint_reports_database_and_cache_readiness(): void
    {
        $this->get(route('health'))
            ->assertOk()
            ->assertJson(['status' => 'ok']);
    }

    public function test_health_endpoint_remains_available_during_maintenance_and_reports_failure(): void
    {
        Setting::query()->create([
            'key' => 'maintenance_mode',
            'value' => '1',
        ]);
        Cache::forget('settings.cache');

        $this->get(route('health'))
            ->assertOk()
            ->assertJson(['status' => 'ok']);

        $databaseDefault = config('database.default');
        config(['database.default' => 'missing']);

        $this->get(route('health'))
            ->assertServiceUnavailable()
            ->assertJson(['status' => 'unavailable']);

        config(['database.default' => $databaseDefault]);
    }
}
