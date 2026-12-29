<?php

use App\Exceptions\ApiExceptionHandler;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsureUserHasAdminAccess;
use App\Http\Middleware\EnsureUserHasPermission;
use App\Http\Middleware\LogApiRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Trust Render / reverse-proxy TLS and forwarded-IP headers cleanly.
        $middleware->trustProxies(at: '*');

        // Enable Sanctum stateful SPA cookie authentication for first-party frontend origins.
        $middleware->statefulApi();

        // Attach correlation IDs and request timing logs to all API endpoints.
        $middleware->api(prepend: [
            LogApiRequests::class,
        ]);

        // Register security & RBAC middleware aliases for route groups.
        $middleware->alias([
            'active.account' => EnsureAccountIsActive::class,
            'admin.access' => EnsureUserHasAdminAccess::class,
            'permission' => EnsureUserHasPermission::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Always return JSON for `/api/*` requests regardless of Accept header.
        $exceptions->shouldRenderJsonWhen(static function (Request $request, Throwable $e): bool {
            return $request->is('api/*') || $request->expectsJson();
        });

        // Route all API exceptions through our consistent, non-leaking JSON renderer.
        $exceptions->render(static function (Throwable $exception, Request $request) {
            return ApiExceptionHandler::render($exception, $request);
        });
    })->create();
