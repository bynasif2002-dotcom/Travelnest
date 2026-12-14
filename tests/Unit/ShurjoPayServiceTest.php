<?php

namespace Tests\Unit;

use App\Services\Payments\ShurjoPayService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ShurjoPayServiceTest extends TestCase
{
    public function test_get_token_retries_transient_gateway_failures(): void
    {
        config([
            'services.shurjopay.sandbox' => true,
            'services.shurjopay.retry_times' => 3,
            'services.shurjopay.retry_delay_ms' => 1,
        ]);

        Http::fake([
            'https://sandbox.shurjopayment.com/api/get_token' => Http::sequence()
                ->push([], 429)
                ->push([], 503)
                ->push(['token' => 'gateway-token', 'store_id' => 'store-1'], 200),
        ]);

        $result = app(ShurjoPayService::class)->getToken();

        $this->assertSame('gateway-token', $result['token']);
        Http::assertSentCount(3);
    }

    public function test_get_token_returns_null_when_gateway_connection_fails(): void
    {
        config([
            'services.shurjopay.sandbox' => true,
            'services.shurjopay.retry_times' => 1,
        ]);

        Http::fake([
            '*' => Http::failedConnection('Gateway unreachable'),
        ]);

        $this->assertNull(app(ShurjoPayService::class)->getToken());
        Http::assertSentCount(1);
    }
}
