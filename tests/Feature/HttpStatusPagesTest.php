<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

final class HttpStatusPagesTest extends TestCase
{
    public function test_missing_route_renders_scenic_404_status_page(): void
    {
        $this->assertFileExists(public_path('images/errors/status-cabin-clean.jpg'));

        $response = $this->get('/missing-property-page-check-404');

        $response->assertNotFound();
        $response->assertSee('data-status-code="404"', false);
        $response->assertSee('PAGE NOT FOUND');
        $response->assertSee('Looks Like You’ve Strayed from the Path. Let’s Get You Back On Track.');
        $response->assertSee('images/errors/status-cabin-clean.jpg', false);
        $response->assertSee('Back To Home');
    }

    public function test_forbidden_response_renders_scenic_403_status_page_with_custom_reason(): void
    {
        Route::middleware('web')->get('/_test-status/403', fn () => abort(403, 'Role clearance needed for verification desk.'));

        $response = $this->get('/_test-status/403');

        $response->assertForbidden();
        $response->assertSee('data-status-code="403"', false);
        $response->assertSee('ACCESS FORBIDDEN');
        $response->assertSee('Role clearance needed for verification desk.');
        $response->assertSee('images/errors/status-cabin-clean.jpg', false);
        $response->assertSee('Back To Home');
    }

    public function test_explicit_error_status_codes_render_matching_scenic_status_pages(): void
    {
        Route::middleware('web')->get('/_test-status/401', fn () => abort(401));
        Route::middleware('web')->get('/_test-status/402', fn () => abort(402));
        Route::middleware('web')->get('/_test-status/419', fn () => abort(419));
        Route::middleware('web')->get('/_test-status/429', fn () => abort(429));
        Route::middleware('web')->get('/_test-status/500', fn () => abort(500));
        Route::middleware('web')->get('/_test-status/503', fn () => abort(503));

        $cases = [
            ['/_test-status/401', 401, 'AUTHENTICATION REQUIRED', 'Sign In'],
            ['/_test-status/402', 402, 'PAYMENT REQUIRED', 'View Plans'],
            ['/_test-status/419', 419, 'PAGE EXPIRED', 'Refresh Page'],
            ['/_test-status/429', 429, 'TOO MANY REQUESTS', 'Retry Now'],
            ['/_test-status/500', 500, 'INTERNAL SERVER ERROR', 'Try Again'],
            ['/_test-status/503', 503, 'SERVICE UNAVAILABLE', 'Check Again'],
        ];

        foreach ($cases as [$uri, $code, $eyebrow, $secondaryLabel]) {
            $response = $this->get($uri);

            $response->assertStatus($code);
            $response->assertSee('data-status-code="'.$code.'"', false);
            $response->assertSee($eyebrow);
            $response->assertSee('images/errors/status-cabin-clean.jpg', false);
            $response->assertSee('Back To Home');
            $response->assertSee($secondaryLabel);
        }
    }

    public function test_unlisted_4xx_and_5xx_status_codes_render_dynamic_scenic_fallbacks(): void
    {
        Route::middleware('web')->get('/_test-status/418', fn () => abort(418));
        Route::middleware('web')->get('/_test-status/502', fn () => abort(502));
        Route::middleware('web')->get('/_test-status/504', fn () => abort(504));
        Route::middleware('web')->get('/_test-status/507', fn () => abort(507));

        $teapot = $this->get('/_test-status/418');
        $teapot->assertStatus(418);
        $teapot->assertSee('data-status-code="418"', false);
        $teapot->assertSee('STATUS 418 · REQUEST NOTICE');
        $teapot->assertSee('images/errors/status-cabin-clean.jpg', false);

        $badGateway = $this->get('/_test-status/502');
        $badGateway->assertStatus(502);
        $badGateway->assertSee('data-status-code="502"', false);
        $badGateway->assertSee('BAD GATEWAY');
        $badGateway->assertSee('images/errors/status-cabin-clean.jpg', false);

        $gatewayTimeout = $this->get('/_test-status/504');
        $gatewayTimeout->assertStatus(504);
        $gatewayTimeout->assertSee('data-status-code="504"', false);
        $gatewayTimeout->assertSee('GATEWAY TIMEOUT');
        $gatewayTimeout->assertSee('images/errors/status-cabin-clean.jpg', false);

        $insufficientStorage = $this->get('/_test-status/507');
        $insufficientStorage->assertStatus(507);
        $insufficientStorage->assertSee('data-status-code="507"', false);
        $insufficientStorage->assertSee('STATUS 507 · SERVER ERROR');
        $insufficientStorage->assertSee('images/errors/status-cabin-clean.jpg', false);
    }

    public function test_unhandled_server_exception_in_production_renders_scenic_500_without_leaking_trace(): void
    {
        config(['app.debug' => false]);
        Route::middleware('web')->get('/_test-status/crash', function (): void {
            throw new RuntimeException('Sensitive database connection string leak');
        });

        $response = $this->get('/_test-status/crash');

        $response->assertInternalServerError();
        $response->assertSee('data-status-code="500"', false);
        $response->assertSee('INTERNAL SERVER ERROR');
        $response->assertSee('images/errors/status-cabin-clean.jpg', false);
        $response->assertDontSee('Sensitive database connection string leak');
    }

    public function test_json_requests_continue_receiving_json_error_payloads(): void
    {
        $response = $this->getJson('/api/missing-endpoint-for-json-check');

        $response->assertNotFound();
        $response->assertJsonStructure(['message']);
    }
}
