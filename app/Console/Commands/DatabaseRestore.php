<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;

class DatabaseRestore extends Command
{
    protected $signature = 'travelnest:restore
                            {path : Absolute path to the SQL backup file}
                            {--force : Skip the destructive-operation confirmation}';

    protected $description = 'Restore a MySQL database from a SQL backup file';

    public function handle(): int
    {
        $path = $this->argument('path');

        if (!is_file($path) || !is_readable($path) || filesize($path) === 0) {
            $this->error("Backup file is missing, unreadable, or empty: {$path}");
            return self::FAILURE;
        }

        if (!$this->option('force') && !$this->confirm(
            'This will overwrite the configured database. Continue?'
        )) {
            $this->info('Database restore cancelled.');
            return self::SUCCESS;
        }

        $connectionName = config('database.default');
        $connection = config("database.connections.{$connectionName}");

        if (($connection['driver'] ?? null) !== 'mysql') {
            $this->error('The travelnest:restore command currently supports MySQL connections only.');
            return self::FAILURE;
        }

        $stream = fopen($path, 'rb');
        if ($stream === false) {
            $this->error("Unable to read backup file: {$path}");
            return self::FAILURE;
        }

        $command = [
            'mysql',
            '--host=' . ($connection['host'] ?? '127.0.0.1'),
            '--port=' . ($connection['port'] ?? 3306),
            '--user=' . ($connection['username'] ?? 'root'),
            '--database=' . ($connection['database'] ?? ''),
        ];

        $result = Process::forever()
            ->env(['MYSQL_PWD' => $connection['password'] ?? ''])
            ->input($stream)
            ->run($command);

        fclose($stream);

        if (!$result->successful()) {
            $this->error('Database restore failed: ' . trim($result->errorOutput()));
            return self::FAILURE;
        }

        $this->info("Database restore completed from: {$path}");
        return self::SUCCESS;
    }
}
