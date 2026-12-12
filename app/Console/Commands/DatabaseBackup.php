<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;

class DatabaseBackup extends Command
{
    protected $signature = 'travelnest:backup
                            {--path= : Absolute path for the SQL backup file}';

    protected $description = 'Create a MySQL database backup using mysqldump';

    public function handle(): int
    {
        $connectionName = config('database.default');
        $connection = config("database.connections.{$connectionName}");

        if (($connection['driver'] ?? null) !== 'mysql') {
            $this->error('The travelnest:backup command currently supports MySQL connections only.');
            return self::FAILURE;
        }

        $path = $this->option('path')
            ?: storage_path('backups/travelnest-' . now()->format('Ymd_His') . '.sql');

        $directory = dirname($path);
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            $this->error("Unable to create backup directory: {$directory}");
            return self::FAILURE;
        }

        $command = [
            'mysqldump',
            '--host=' . ($connection['host'] ?? '127.0.0.1'),
            '--port=' . ($connection['port'] ?? 3306),
            '--user=' . ($connection['username'] ?? 'root'),
            '--single-transaction',
            '--routines',
            '--triggers',
            '--events',
            '--result-file=' . $path,
            $connection['database'] ?? '',
        ];

        $result = Process::forever()
            ->env(['MYSQL_PWD' => $connection['password'] ?? ''])
            ->run($command);

        if (!$result->successful() || !is_file($path) || filesize($path) === 0) {
            if (is_file($path)) {
                unlink($path);
            }

            $this->error('Database backup failed: ' . trim($result->errorOutput()));
            return self::FAILURE;
        }

        $this->info("Database backup created: {$path}");
        return self::SUCCESS;
    }
}
