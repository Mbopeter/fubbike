<?php

namespace App\Services;

use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Encapsulates system health verification (application liveness and database
 * connection checks) cleanly behind dependency injection so controllers stay thin.
 */
class HealthCheckService
{
    public function __construct(
        private readonly ConnectionResolverInterface $db,
    ) {}

    /**
     * Executes lightweight connectivity checks without exposing credentials or SQL errors.
     *
     * @return array{healthy: bool, checks: array{app: string, database: string}, timestamp: string, service: string}
     */
    public function check(): array
    {
        $databaseStatus = 'connected';
        $healthy = true;

        try {
            // Execute a minimal query rather than only opening a socket to verify query readiness.
            $this->db->connection()->select('SELECT 1');
        } catch (Throwable $exception) {
            $healthy = false;
            $databaseStatus = 'disconnected';

            // Log connection failure internally without leaking DSN or credentials externally.
            Log::channel('api')->error('Database health check failed.', [
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);
        }

        return [
            'healthy' => $healthy,
            'service' => (string) config('app.name', 'ApexTrail API'),
            'checks' => [
                'app' => 'ok',
                'database' => $databaseStatus,
            ],
            'timestamp' => now()->toIso8601String(),
        ];
    }
}
