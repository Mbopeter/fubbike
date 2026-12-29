<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\DiagnosticsValidationRequest;
use App\Repositories\Contracts\StoreSettingRepositoryInterface;
use Illuminate\Http\JsonResponse;

/**
 * Foundation diagnostics controller demonstrating FormRequest validation,
 * repository dependency injection, and standardized JSON responses.
 */
class DiagnosticsController extends ApiController
{
    public function __construct(
        private readonly StoreSettingRepositoryInterface $settingsRepository,
    ) {}

    /**
     * Validates and echoes sanitized diagnostic metadata (used to verify FormRequest pipeline).
     */
    public function validatePayload(DiagnosticsValidationRequest $request): JsonResponse
    {
        return $this->success(
            data: $request->validated(),
            message: 'Payload validated successfully.'
        );
    }

    /**
     * Returns public-safe store configuration keys via the settings repository.
     */
    public function publicSettings(): JsonResponse
    {
        return $this->success(
            data: $this->settingsRepository->getPublicSettings(),
            message: 'Public settings retrieved.'
        );
    }
}
