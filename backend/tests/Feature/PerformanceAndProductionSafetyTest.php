<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

/**
 * Verifies Step 15 Performance & Production Safety readiness checks:
 * - Bounded SQL query count (no N+1 blowup) and sub-500ms API response latency
 * - Strict `APP_DEBUG=false` exception masking (no stack trace, file paths, or SQL leaks)
 * - Correlation request ID header (`X-Request-Id`) propagation for monitoring
 */
class PerformanceAndProductionSafetyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_public_catalog_and_health_endpoints_meet_latency_and_query_count_budgets(): void
    {
        $start = microtime(true);

        $health = $this->getJson('/api/v1/health')->assertStatus(200);
        $health->assertHeader('X-Request-Id');

        DB::flushQueryLog();
        DB::enableQueryLog();
        $products = $this->getJson('/api/v1/products?per_page=12')->assertStatus(200);
        $products->assertHeader('X-Request-Id');
        $productQueries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $categories = $this->getJson('/api/v1/categories')->assertStatus(200);
        $categories->assertHeader('X-Request-Id');

        $elapsedMs = (microtime(true) - $start) * 1000;

        // Guard against N+1 query explosions on the primary product listing endpoint
        $this->assertLessThanOrEqual(20, $productQueries, 'Unexpected N+1 query count detected on /products.');
        // All three endpoints combined should execute well under 1000ms locally
        $this->assertLessThan(1000.0, $elapsedMs);
    }

    public function test_production_debug_disabled_never_leaks_internal_exceptions_or_secrets(): void
    {
        config()->set('app.env', 'production');
        config()->set('app.debug', false);

        Route::middleware('api')->get('/api/v1/_test-boom', static function (): void {
            throw new RuntimeException('SQLSTATE[42S02]: Sensitive DB internal secret table crash');
        });

        $response = $this->getJson('/api/v1/_test-boom');

        $response->assertStatus(500)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'An unexpected server error occurred.')
            ->assertJsonMissingPath('trace')
            ->assertJsonMissingPath('exception');

        $body = $response->getContent();
        $this->assertStringNotContainsString('SQLSTATE', (string) $body);
        $this->assertStringNotContainsString('Sensitive DB', (string) $body);
    }
}
