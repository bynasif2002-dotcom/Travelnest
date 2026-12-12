<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class DeploymentCheckCommandTest extends TestCase
{
    public function test_deployment_check_passes_for_a_production_ready_configuration(): void
    {
        $storagePath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'travelnest-deploy-check';
        File::deleteDirectory($storagePath);
        mkdir($storagePath . DIRECTORY_SEPARATOR . 'logs', 0775, true);
        $this->app->useStoragePath($storagePath);

        config([
            'app.key' => 'base64:' . base64_encode(str_repeat('k', 32)),
            'app.env' => 'production',
            'app.debug' => false,
            'app.url' => 'https://travelnest.example.test',
            'session.secure' => true,
            'database.default' => 'sqlite',
            'database.connections.sqlite' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
            ],
            'cache.default' => 'array',
        ]);

        $this->artisan('travelnest:deploy-check')
            ->assertSuccessful()
            ->expectsOutput('Deployment readiness checks passed.');

        File::deleteDirectory($storagePath);
    }
}
