<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;

/**
 * Provides a consistent JSON response envelope for every `/api/v1/*` endpoint:
 * `{ success: bool, message: string, data: mixed, errors: mixed, meta: mixed }`.
 */
final class ApiResponse
{
    /**
     * Builds a standardized success JSON response.
     *
     * @param  mixed  $data  Payload returned to the client.
     * @param  string  $message  Human-readable summary message.
     * @param  int  $status  HTTP status code (default 200).
     * @param  array<string, mixed>|null  $meta  Optional pagination or diagnostic metadata.
     */
    public static function success(
        mixed $data = null,
        string $message = 'Request completed successfully.',
        int $status = 200,
        ?array $meta = null
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'errors' => null,
            'meta' => $meta,
        ], $status);
    }

    /**
     * Builds a standardized error JSON response without exposing server internals.
     *
     * @param  string  $message  Safe user-facing error description.
     * @param  int  $status  HTTP error status code.
     * @param  mixed  $errors  Field validation errors or error code details.
     * @param  array<string, mixed>|null  $meta  Optional correlation metadata (e.g., request_id).
     */
    public static function error(
        string $message,
        int $status = 400,
        mixed $errors = null,
        ?array $meta = null
    ): JsonResponse {
        return response()->json([
            'success' => false,
            'message' => $message,
            'data' => null,
            'errors' => $errors,
            'meta' => $meta,
        ], $status);
    }
}
