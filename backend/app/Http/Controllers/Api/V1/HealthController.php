<?php

namespace App\Http\Controllers\Api\V1;

use App\Services\HealthCheckService;
use Illuminate\Http\JsonResponse;

/**
 * Exposes system liveness and database readiness at `GET /api/v1/health`.
 */
class HealthController extends ApiController
{
    public function __construct(
        private readonly HealthCheckService $healthCheckService,
    ) {}

    /**
     * Returns HTTP 200 when application and database checks pass, or 503 when degraded.
     */
    public function __invoke(): JsonResponse
    {
        $report = $this->healthCheckService->check();

        if (! $report['healthy']) {
            return $this->error(
                message: 'Service is running in a degraded state.',
                status: 503,
                errors: $report['checks']
            );
        }

        return $this->success(
            data: [
                'service' => $report['service'],
                'status' => 'ok',
                'checks' => $report['checks'],
                'timestamp' => $report['timestamp'],
            ],
            message: 'API service is operational.'
        );
    }
}
