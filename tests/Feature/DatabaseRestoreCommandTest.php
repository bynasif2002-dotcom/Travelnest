<?php

namespace Tests\Feature;

use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

class DatabaseRestoreCommandTest extends TestCase
{
    public function test_restore_command_streams_a_valid_backup_to_mysql(): void
    {
        $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'travelnest-restore-test.sql';
        $sql = "-- TravelNest restore\nSELECT 1;\n";
        file_put_contents($path, $sql);

        config([
            'database.default' => 'mysql',
            'database.connections.mysql' => [
                'driver' => 'mysql',
                'host' => '127.0.0.1',
                'port' => 3306,
                'database' => 'travelnest',
                'username' => 'restore-user',
                'password' => 'restore-password',
            ],
        ]);

        $capturedInput = '';
        Process::fake(function (PendingProcess $process) use (&$capturedInput) {
            $capturedInput = stream_get_contents($process->input);
            return Process::result();
        });

        $this->artisan('travelnest:restore', [
            'path' => $path,
            '--force' => true,
        ])
            ->assertSuccessful()
            ->expectsOutput("Database restore completed from: {$path}");

        $this->assertSame($sql, $capturedInput);
        Process::assertRan(function (PendingProcess $process) {
            return is_array($process->command)
                && $process->command[0] === 'mysql'
                && in_array('--user=restore-user', $process->command, true)
                && in_array('--database=travelnest', $process->command, true);
        });

        @unlink($path);
    }
}
