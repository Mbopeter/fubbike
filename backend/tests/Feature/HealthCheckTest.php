<?php

namespace Tests\Feature;

use App\Services\HealthCheckService;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\ConnectionResolverInterface;
use RuntimeException;
use Tests\TestCase;

/**
 * Verifies `/api/v1/health` operational readiness, correlation headers,
 * and safe 503 degraded reporting when database connectivity fails.
 */
class HealthCheckTest extends TestCase
{
    public function test_api_health_endpoint_returns_operational_status(): void
    {
        $response = $this->getJson('/api/v1/health');

        $response->assertStatus(200)
            ->assertHeader('X-Request-Id')
            ->assertJson([
                'success' => true,
                'data' => [
                    'status' => 'ok',
                    'checks' => [
                        'app' => 'ok',
                        'database' => 'connected',
                    ],
                ],
                'errors' => null,
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'data' => ['service', 'status', 'checks' => ['app', 'database'], 'timestamp'],
                'errors',
                'meta',
            ]);
    }

    public function test_api_health_endpoint_returns_503_safely_when_database_fails(): void
    {
        $brokenConnection = $this->createMock(ConnectionInterface::class);
        $brokenConnection->method('select')
            ->willThrowException(new RuntimeException('Simulated connection refused with secret_password_123'));

        $brokenResolver = $this->createMock(ConnectionResolverInterface::class);
        $brokenResolver->method('connection')->willReturn($brokenConnection);

        $this->app->instance(HealthCheckService::class, new HealthCheckService($brokenResolver));

        $response = $this->getJson('/api/v1/health');

        $response->assertStatus(503)
            ->assertJson([
                'success' => false,
                'data' => null,
                'errors' => [
                    'app' => 'ok',
                    'database' => 'disconnected',
                ],
            ]);

        // Ensure raw exception details or sensitive strings never leak externally.
        $this->assertStringNotContainsString('secret_password_123', $response->getContent());
    }
}
