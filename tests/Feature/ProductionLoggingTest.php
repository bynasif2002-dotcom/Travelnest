<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class ProductionLoggingTest extends TestCase
{
    public function test_json_log_channel_writes_structured_records(): void
    {
        $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'travelnest-json.log';
        @unlink($path);

        config(['logging.channels.json.with.stream' => $path]);
        Log::forgetChannel('json');

        Log::channel('json')->info('Structured production event', [
            'request_id' => 'request-123',
        ]);
        Log::forgetChannel('json');

        $record = json_decode((string) file_get_contents($path), true);

        $this->assertSame('Structured production event', $record['message']);
        $this->assertSame('request-123', $record['context']['request_id']);
        $this->assertSame('INFO', $record['level_name']);

        @unlink($path);
    }
}
