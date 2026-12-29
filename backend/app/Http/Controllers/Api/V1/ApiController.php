<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\ApiResponse;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;

/**
 * Base controller for `/api/v1/*` endpoints providing consistent JSON response helpers.
 */
abstract class ApiController extends Controller
{
    /**
     * @param  array<string, mixed>|null  $meta
     */
    protected function success(
        mixed $data = null,
        string $message = 'Request completed successfully.',
        int $status = 200,
        ?array $meta = null
    ): JsonResponse {
        return ApiResponse::success($data, $message, $status, $meta);
    }

    /**
     * Returns a paginated success envelope matching the `/api/v1/*` meta structure.
     */
    protected function paginated(
        LengthAwarePaginator $paginator,
        mixed $items,
        string $message = 'Items retrieved.'
    ): JsonResponse {
        return $this->success(
            data: $items,
            message: $message,
            meta: [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ]
        );
    }

    /**
     * @param  array<string, mixed>|null  $meta
     */
    protected function error(
        string $message,
        int $status = 400,
        mixed $errors = null,
        ?array $meta = null
    ): JsonResponse {
        return ApiResponse::error($message, $status, $errors, $meta);
    }
}
