<?php

namespace Tests\Feature;

use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

class DatabaseBackupCommandTest extends TestCase
{
    public function test_backup_command_creates_a_mysql_dump_file(): void
    {
        $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'travelnest-backup-test.sql';
        @unlink($path);

        config([
            'database.default' => 'mysql',
            'database.connections.mysql' => [
                'driver' => 'mysql',
                'host' => '127.0.0.1',
                'port' => 3306,
                'database' => 'travelnest',
                'username' => 'backup-user',
                'password' => 'backup-password',
            ],
        ]);

        Process::fake(function (PendingProcess $process) use ($path) {
            file_put_contents($path, "-- TravelNest backup\n");
            return Process::result();
        });

        $this->artisan('travelnest:backup', ['--path' => $path])
            ->assertSuccessful()
            ->expectsOutput("Database backup created: {$path}");

        $this->assertFileExists($path);
        Process::assertRan(function (PendingProcess $process) use ($path) {
            return is_array($process->command)
                && $process->command[0] === 'mysqldump'
                && in_array('--user=backup-user', $process->command, true)
                && in_array('--result-file=' . $path, $process->command, true);
        });

        @unlink($path);
    }
}
