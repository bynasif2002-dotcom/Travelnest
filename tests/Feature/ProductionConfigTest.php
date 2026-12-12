<?php

namespace Tests\Feature;

use App\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Tests\TestCase;

class ProductionConfigTest extends TestCase
{
    public function test_trusted_proxy_configuration_honors_forwarded_https(): void
    {
        config(['app.trusted_proxies' => '127.0.0.1']);

        $request = Request::create(
            'http://travelnest.example.test',
            'GET',
            [],
            [],
            [],
            [
                'REMOTE_ADDR' => '127.0.0.1',
                'HTTP_X_FORWARDED_PROTO' => 'https',
                'HTTP_X_FORWARDED_HOST' => 'travelnest.example.test',
            ]
        );

        $response = app(TrustProxies::class)->handle(
            $request,
            fn (Request $handledRequest) => response()->json([
                'secure' => $handledRequest->isSecure(),
                'host' => $handledRequest->getHost(),
            ])
        );

        $this->assertTrue($response->getData()->secure);
        $this->assertSame('travelnest.example.test', $response->getData()->host);
    }
}
