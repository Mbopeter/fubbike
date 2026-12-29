<?php

namespace App\Exceptions;

use App\Support\ApiResponse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

/**
 * Centralizes exception-to-JSON translation for all API requests.
 * Ensures callers receive consistent error envelopes and never see sensitive
 * stack traces, SQL fragments, or server internals in production.
 */
final class ApiExceptionHandler
{
    public static function render(Throwable $exception, Request $request): ?JsonResponse
    {
        // Only intercept API routes or callers explicitly expecting JSON.
        if (! $request->is('api/*') && ! $request->expectsJson()) {
            return null;
        }

        $requestId = $request->attributes->get('request_id');
        $meta = $requestId ? ['request_id' => $requestId] : null;

        if ($exception instanceof ValidationException) {
            return ApiResponse::error(
                message: 'The given data was invalid.',
                status: 422,
                errors: $exception->errors(),
                meta: $meta
            );
        }

        if ($exception instanceof AuthenticationException) {
            $message = ($exception->getMessage() && $exception->getMessage() !== 'Unauthenticated.')
                ? $exception->getMessage()
                : 'Authentication is required to access this resource.';

            return ApiResponse::error(
                message: $message,
                status: 401,
                meta: $meta
            );
        }

        if ($exception instanceof AuthorizationException || $exception instanceof AccessDeniedHttpException) {
            Log::channel('security')->warning('Unauthorized API access attempt.', [
                'request_id' => $requestId,
                'path' => $request->path(),
                'method' => $request->method(),
                'user_id' => $request->user()?->id,
                'ip' => $request->ip(),
            ]);

            return ApiResponse::error(
                message: 'You are not authorized to perform this action.',
                status: 403,
                meta: $meta
            );
        }

        if ($exception instanceof ModelNotFoundException || $exception instanceof NotFoundHttpException) {
            return ApiResponse::error(
                message: 'The requested resource could not be found.',
                status: 404,
                meta: $meta
            );
        }

        if ($exception instanceof MethodNotAllowedHttpException) {
            return ApiResponse::error(
                message: 'The HTTP method is not supported for this endpoint.',
                status: 405,
                meta: $meta
            );
        }

        if ($exception instanceof ThrottleRequestsException) {
            Log::channel('security')->warning('API rate limit exceeded.', [
                'request_id' => $requestId,
                'path' => $request->path(),
                'ip' => $request->ip(),
            ]);

            return ApiResponse::error(
                message: 'Too many requests. Please wait before trying again.',
                status: 429,
                meta: $meta
            );
        }

        if ($exception instanceof HttpExceptionInterface) {
            $status = $exception->getStatusCode();
            $message = $status >= 500 && ! config('app.debug')
                ? 'An unexpected server error occurred.'
                : ($exception->getMessage() ?: 'Request could not be processed.');

            return ApiResponse::error(message: $message, status: $status, meta: $meta);
        }

        // Log full diagnostic context internally, but keep external response strictly generic.
        Log::channel('api')->error('Unhandled API exception.', [
            'request_id' => $requestId,
            'exception' => $exception::class,
            'message' => $exception->getMessage(),
            'path' => $request->path(),
            'method' => $request->method(),
            'user_id' => $request->user()?->id,
        ]);

        return ApiResponse::error(
            message: config('app.debug') ? $exception->getMessage() : 'An unexpected server error occurred.',
            status: 500,
            meta: $meta
        );
    }
}
