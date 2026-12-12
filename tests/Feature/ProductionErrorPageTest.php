<?php

namespace Tests\Feature;

use App\Exceptions\Handler;
use Exception;
use Illuminate\Http\Request;
use Tests\TestCase;

class ProductionErrorPageTest extends TestCase
{
    public function test_missing_page_uses_safe_custom_error_page(): void
    {
        $this->get('/missing-travelnest-page')
            ->assertNotFound()
            ->assertSee('Page Not Found')
            ->assertSee('Return to TravelNest');
    }

    public function test_server_error_page_does_not_render_exception_details(): void
    {
        config(['app.debug' => false]);

        $response = app(Handler::class)->render(
            Request::create('/'),
            new Exception('Sensitive internal error details')
        );

        $this->assertSame(500, $response->getStatusCode());
        $this->assertStringContainsString('Server Error', $response->getContent());
        $this->assertStringNotContainsString('Sensitive internal error details', $response->getContent());
    }
}
